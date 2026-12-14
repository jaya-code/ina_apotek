<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Pbf;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::with(['category', 'unit', 'batches', 'consignorPbf', 'productUnits.unit']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhereHas('productUnits', function ($sub) use ($search) {
                        $sub->where('barcode', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->filled('type')) {
            if ($request->type === 'consignment') {
                $query->where('is_consignment', true);
            } elseif ($request->type === 'regular') {
                $query->where('is_consignment', false);
            }
        }

        $products = $query->orderBy('name', 'asc')->paginate(15)->withQueryString();
        $categories = Category::orderBy('name', 'asc')->get();
        $units = Unit::orderBy('name', 'asc')->get();
        $pbfs = Pbf::orderBy('name', 'asc')->get();
        $defaultApotekMargin = (float) Setting::get('default_margin', 20.00);

        return view('products.index', compact('products', 'categories', 'units', 'pbfs', 'defaultApotekMargin'));
    }

    public function export(): StreamedResponse
    {
        $products = Product::with(['category', 'unit', 'consignorPbf', 'batches'])->orderBy('name', 'asc')->get();
        $filename = 'katalog_obat_'.date('Y-m-d_H-i').'.csv';

        return response()->streamDownload(function () use ($products) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Obat',
                'Barcode',
                'Nama Obat',
                'Kategori',
                'Satuan',
                'Harga HPP (Rp)',
                'Margin (%)',
                'Harga Jual (Rp)',
                'Stok Minimal',
                'Stok Sekarang',
                'Status',
                'Tipe Produk',
                'PBF Penitip',
                'Keterangan',
            ], ';');

            foreach ($products as $p) {
                fputcsv($handle, [
                    $p->code,
                    $p->barcode ?? '',
                    $p->name,
                    $p->category?->name ?? 'Umum',
                    $p->unit?->short_name ?? $p->unit?->name ?? 'Pcs',
                    $p->last_hpp,
                    $p->custom_margin ?? '',
                    $p->selling_price,
                    $p->min_stock,
                    $p->current_stock,
                    $p->is_active ? 'Aktif' : 'Nonaktif',
                    $p->is_consignment ? 'Konsinyasi' : 'Reguler',
                    $p->consignorPbf?->name ?? '-',
                    $p->description ?? '',
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function downloadTemplate(): StreamedResponse
    {
        $filename = 'template_import_katalog_obat.xlsx';
        $categories = Category::orderBy('name', 'asc')->pluck('name')->toArray();
        $units = Unit::orderBy('name', 'asc')->get()->map(function ($u) {
            return $u->short_name ? "{$u->name} ({$u->short_name})" : $u->name;
        })->toArray();

        return response()->streamDownload(function () use ($categories, $units) {
            $spreadsheet = new Spreadsheet;

            // ----------------------------------------------------
            // SHEET 1: Data Obat (Template Import)
            // ----------------------------------------------------
            $sheet1 = $spreadsheet->getActiveSheet();
            $sheet1->setTitle('Data Obat (Template)');

            $headers = [
                'Kode Obat',
                'Barcode',
                'Nama Obat',
                'Kategori',
                'Satuan',
                'Harga HPP (Rp)',
                'Margin (%)',
                'Harga Jual (Rp)',
                'Stok Minimal',
                'Stok Sekarang',
                'Status',
                'Tipe Produk',
                'PBF Penitip',
                'Keterangan',
            ];

            $sheet1->fromArray($headers, null, 'A1');
            $sheet1->getStyle('A1:N1')->getFont()->setBold(true);
            $sheet1->getStyle('A1:N1')->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFD9EAD3'); // Light green

            $sampleRow1 = [
                'MED-0001',
                '899123456789',
                'Paracetamol 500mg Tablet',
                ! empty($categories) ? $categories[0] : 'Obat Bebas',
                ! empty($units) ? explode(' (', $units[0])[0] : 'Strip',
                5000,
                20,
                6000,
                10,
                100,
                'Aktif',
                'Reguler',
                '',
                'Obat penurun panas & pereda nyeri',
            ];

            $sampleRow2 = [
                'MED-0002',
                '899987654321',
                'Amoxicillin 500mg Kaplet',
                count($categories) > 1 ? $categories[1] : 'Obat Keras',
                count($units) > 1 ? explode(' (', $units[1])[0] : 'Box',
                12000,
                25,
                15000,
                5,
                50,
                'Aktif',
                'Konsinyasi',
                'PT Bina Sanita',
                'Produk konsinyasi penitipan PBF',
            ];

            $sheet1->fromArray($sampleRow1, null, 'A2');
            $sheet1->fromArray($sampleRow2, null, 'A3');

            foreach (range('A', 'N') as $col) {
                $sheet1->getColumnDimension($col)->setAutoSize(true);
            }

            // ----------------------------------------------------
            // SHEET 2: Panduan & Referensi
            // ----------------------------------------------------
            $sheet2 = $spreadsheet->createSheet();
            $sheet2->setTitle('Panduan & Referensi');

            $sheet2->setCellValue('A1', 'PANDUAN & DOKUMENTASI ISIAN IMPORT KATALOG OBAT');
            $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(13);

            $sheet2->setCellValue('A3', '1. Petunjuk Pengisian Data Obat (Sheet 1):');
            $sheet2->getStyle('A3')->getFont()->setBold(true);
            $sheet2->setCellValue('A4', '- Isi data obat di Sheet "Data Obat (Template)" mulai dari baris 2 (setelah header).');
            $sheet2->setCellValue('A5', '- Jika Kode Obat atau Nama Obat sudah terdaftar di sistem, data obat tersebut akan otomatis DI-UPDATE.');
            $sheet2->setCellValue('A6', '- Kolom Tipe Produk diisi "Konsinyasi" atau "Reguler". Jika Konsinyasi, isi kolom PBF Penitip dengan nama supplier/PBF.');
            $sheet2->setCellValue('A7', '- Jika Kategori, Satuan, atau PBF Penitip belum ada di database, sistem akan OTOMATIS MEMBUATKAN baru.');

            $sheet2->setCellValue('A9', '2. DAFTAR KATEGORI TERDAFTAR SAAT INI');
            $sheet2->getStyle('A9')->getFont()->setBold(true);
            $sheet2->setCellValue('A10', 'Nama Kategori');
            $sheet2->getStyle('A10')->getFont()->setBold(true);

            $rowIdx = 11;
            if (! empty($categories)) {
                foreach ($categories as $catName) {
                    $sheet2->setCellValue("A{$rowIdx}", $catName);
                    $rowIdx++;
                }
            } else {
                $sheet2->setCellValue("A{$rowIdx}", '(Belum ada kategori terdaftar)');
                $rowIdx++;
            }

            $rowIdx += 1;
            $sheet2->setCellValue("A{$rowIdx}", '3. DAFTAR SATUAN TERDAFTAR SAAT INI');
            $sheet2->getStyle("A{$rowIdx}")->getFont()->setBold(true);
            $rowIdx++;
            $sheet2->setCellValue("A{$rowIdx}", 'Nama Satuan (Singkatan)');
            $sheet2->getStyle("A{$rowIdx}")->getFont()->setBold(true);
            $rowIdx++;

            if (! empty($units)) {
                foreach ($units as $unitName) {
                    $sheet2->setCellValue("A{$rowIdx}", $unitName);
                    $rowIdx++;
                }
            } else {
                $sheet2->setCellValue("A{$rowIdx}", '(Belum ada satuan terdaftar)');
            }

            foreach (range('A', 'D') as $col) {
                $sheet2->getColumnDimension($col)->setAutoSize(true);
            }

            $spreadsheet->setActiveSheetIndex(0);

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $file = $request->file('file');

        // Resolve extension reliably
        $originalExt = strtolower($file->getClientOriginalExtension() ?: '');
        $guessedExt = strtolower($file->guessExtension() ?: '');
        $extension = $originalExt ?: $guessedExt;

        // Resolve file path reliably (handle cases where getRealPath() returns false on Windows/Laragon)
        $path = $file->getRealPath();
        if (empty($path) || ! file_exists($path)) {
            $path = $file->getPathname();
        }

        // If path is still empty or unreadable, store to local storage disk temporarily
        $tempStoredPath = null;
        if (empty($path) || ! file_exists($path) || ! is_readable($path)) {
            $tempExt = in_array($extension, ['xlsx', 'xls', 'csv']) ? $extension : 'tmp';
            $tempStoredPath = $file->storeAs('temp-imports', uniqid('import_', true).'.'.$tempExt, 'local');
            $path = Storage::disk('local')->path($tempStoredPath);
        }

        // Determine if file is Excel (check extension, mime-type, or signature)
        $isExcel = in_array($extension, ['xlsx', 'xls']);
        if (! $isExcel && ! empty($path) && file_exists($path)) {
            $mime = $file->getClientMimeType();
            if (str_contains($mime, 'spreadsheet') || str_contains($mime, 'excel')) {
                $isExcel = true;
            } else {
                try {
                    $detectedType = IOFactory::identify($path);
                    if (in_array($detectedType, ['Xlsx', 'Xls'])) {
                        $isExcel = true;
                    }
                } catch (\Throwable $e) {
                    // Not a binary excel format, fallback to CSV parser
                }
            }
        }

        $rows = [];

        if ($isExcel) {
            try {
                $spreadsheet = IOFactory::load($path);
                $worksheet = $spreadsheet->getSheet(0); // Sheet 1: Data Obat
                $allRows = $worksheet->toArray();
                if (! empty($allRows)) {
                    array_shift($allRows); // Skip header row
                    $rows = $allRows;
                }
            } catch (\Exception $e) {
                if ($tempStoredPath && Storage::disk('local')->exists($tempStoredPath)) {
                    Storage::disk('local')->delete($tempStoredPath);
                }

                return back()->with('error', 'Gagal membaca file Excel (.xlsx): '.$e->getMessage());
            }
        } else {
            if (empty($path) || ! file_exists($path) || ! is_readable($path)) {
                if ($tempStoredPath && Storage::disk('local')->exists($tempStoredPath)) {
                    Storage::disk('local')->delete($tempStoredPath);
                }

                return back()->with('error', 'Gagal memproses file impor: File tidak ditemukan atau tidak dapat diakses di server.');
            }

            $handle = @fopen($path, 'r');
            if (! $handle) {
                if ($tempStoredPath && Storage::disk('local')->exists($tempStoredPath)) {
                    Storage::disk('local')->delete($tempStoredPath);
                }

                return back()->with('error', 'Gagal membaca file impor.');
            }

            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }

            $firstLine = fgets($handle);
            rewind($handle);
            if ($bom === "\xEF\xBB\xBF") {
                fread($handle, 3);
            }

            $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

            $header = fgetcsv($handle, 0, $delimiter);
            while (($r = fgetcsv($handle, 0, $delimiter)) !== false) {
                $rows[] = $r;
            }
            fclose($handle);
        }

        if ($tempStoredPath && Storage::disk('local')->exists($tempStoredPath)) {
            Storage::disk('local')->delete($tempStoredPath);
        }

        if (empty($rows)) {
            return back()->with('error', 'File Excel / CSV kosong atau tidak berisi data obat.');
        }

        $createdCount = 0;
        $updatedCount = 0;

        DB::transaction(function () use ($rows, &$createdCount, &$updatedCount) {
            foreach ($rows as $row) {
                if (empty(array_filter($row))) {
                    continue;
                }

                $code = trim($row[0] ?? '');
                $barcode = trim($row[1] ?? '');
                $name = trim($row[2] ?? '');
                $catName = trim($row[3] ?? '');
                $unitName = trim($row[4] ?? '');

                // Skip documentation header / note lines
                if (str_contains($code, '===') || str_contains($code, 'PANDUAN') || str_contains($code, 'DAFTAR') || str_contains($code, 'Petunjuk') || empty($name)) {
                    continue;
                }
                $hpp = (float) preg_replace('/[^0-9.]/', '', str_replace(',', '.', trim($row[5] ?? '0')));
                $marginStr = trim($row[6] ?? '');
                $customMargin = $marginStr !== '' ? (float) preg_replace('/[^0-9.]/', '', str_replace(',', '.', $marginStr)) : null;
                $sellingPrice = (float) preg_replace('/[^0-9.]/', '', str_replace(',', '.', trim($row[7] ?? '0')));
                $minStock = (int) preg_replace('/[^0-9]/', '', trim($row[8] ?? '0'));
                $currentStock = (int) preg_replace('/[^0-9]/', '', trim($row[9] ?? '0'));
                $statusStr = strtolower(trim($row[10] ?? 'aktif'));
                $isActive = ($statusStr !== 'nonaktif' && $statusStr !== '0' && $statusStr !== 'false');

                // Check for consignment columns
                $typeStr = strtolower(trim($row[11] ?? 'reguler'));
                $isConsignment = str_contains($typeStr, 'konsinyasi') || str_contains($typeStr, 'consignment');
                $pbfName = trim($row[12] ?? '');
                $description = trim($row[13] ?? trim($row[11] ?? ''));

                if (empty($name)) {
                    continue;
                }

                $categoryId = null;
                if (! empty($catName)) {
                    $category = Category::firstOrCreate(
                        ['name' => $catName],
                        ['slug' => Str::slug($catName), 'default_margin' => 20]
                    );
                    $categoryId = $category->id;
                }

                $unitId = null;
                if (! empty($unitName)) {
                    $unit = Unit::where('name', $unitName)->orWhere('short_name', $unitName)->first();
                    if (! $unit) {
                        $unit = Unit::create(['name' => $unitName, 'short_name' => mb_substr($unitName, 0, 10)]);
                    }
                    $unitId = $unit->id;
                }

                $consignorPbfId = null;
                if (! empty($pbfName)) {
                    $pbf = Pbf::where('name', $pbfName)->orWhere('code', $pbfName)->first();
                    if (! $pbf) {
                        $latestPbf = Pbf::latest('id')->first();
                        $nextPbfId = $latestPbf ? $latestPbf->id + 1 : 1;
                        $pbfCode = 'PBF-'.str_pad((string) $nextPbfId, 3, '0', STR_PAD_LEFT);
                        $pbf = Pbf::create(['code' => $pbfCode, 'name' => $pbfName]);
                    }
                    $consignorPbfId = $pbf->id;
                    $isConsignment = true;
                }

                if (empty($code)) {
                    $latest = Product::latest('id')->first();
                    $nextId = $latest ? $latest->id + 1 : 1;
                    $code = 'MED-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
                }

                $product = Product::where('code', $code)->orWhere('name', $name)->first();

                if ($product) {
                    $product->update([
                        'code' => $code,
                        'barcode' => ! empty($barcode) ? $barcode : $product->barcode,
                        'name' => $name,
                        'category_id' => $categoryId ?? $product->category_id,
                        'unit_id' => $unitId ?? $product->unit_id,
                        'last_hpp' => $hpp > 0 ? $hpp : $product->last_hpp,
                        'custom_margin' => $customMargin,
                        'selling_price' => $sellingPrice > 0 ? $sellingPrice : $product->selling_price,
                        'min_stock' => $minStock,
                        'current_stock' => $currentStock >= 0 ? $currentStock : $product->current_stock,
                        'is_consignment' => $isConsignment,
                        'consignor_pbf_id' => $consignorPbfId ?? $product->consignor_pbf_id,
                        'is_active' => $isActive,
                        'description' => ! empty($description) ? $description : $product->description,
                    ]);
                    $updatedCount++;
                } else {
                    Product::create([
                        'code' => $code,
                        'barcode' => $barcode ?: null,
                        'name' => $name,
                        'category_id' => $categoryId,
                        'unit_id' => $unitId,
                        'last_purchase_price' => $hpp,
                        'last_hpp' => $hpp,
                        'custom_margin' => $customMargin,
                        'selling_price' => $sellingPrice,
                        'min_stock' => $minStock,
                        'current_stock' => $currentStock,
                        'is_consignment' => $isConsignment,
                        'consignor_pbf_id' => $consignorPbfId,
                        'is_active' => $isActive,
                        'description' => $description ?: null,
                    ]);
                    $createdCount++;
                }
            }
        });

        return redirect()->route('products.index')->with('success', "Import katalog obat berhasil! {$createdCount} obat baru ditambahkan, {$updatedCount} obat diperbarui.");
    }

    public function create(): View
    {
        $categories = Category::orderBy('name', 'asc')->get();
        $units = Unit::orderBy('name', 'asc')->get();
        $pbfs = Pbf::where('is_active', true)->orderBy('name', 'asc')->get();
        $defaultApotekMargin = (float) Setting::get('default_margin', 20.00);

        // Auto-generate code
        $defaultApotekMargin = (float) Setting::get('default_margin', 20.00);
        $defaultForeignerMarkup = (float) Setting::get('foreigner_markup_percent', 50.00);
        $sellingPriceRounding = (int) Setting::get('selling_price_rounding', 500);
        $nextId = (Product::max('id') ?? 0) + 1;
        $defaultCode = 'MED-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);

        return view('products.create', compact('categories', 'units', 'pbfs', 'defaultApotekMargin', 'defaultForeignerMarkup', 'defaultCode', 'sellingPriceRounding'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:products,code'],
            'barcode' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'custom_margin' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'last_purchase_price' => ['nullable', 'numeric', 'min:0'],
            'last_hpp' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'foreigner_price' => ['nullable', 'numeric', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'is_consignment' => ['sometimes', 'boolean'],
            'consignor_pbf_id' => ['nullable', 'exists:pbfs,id'],
            'is_active' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string'],
            'multi_units.*.unit_id' => ['nullable', 'exists:units,id'],
            'multi_units.*.barcode' => ['nullable', 'string', 'max:50'],
            'multi_units.*.conversion_factor' => ['nullable', 'integer', 'min:2'],
            'multi_units.*.selling_price' => ['nullable', 'numeric', 'min:0'],
            'multi_units.*.foreigner_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_consignment'] = $request->boolean('is_consignment', false);
        if (! $validated['is_consignment']) {
            $validated['consignor_pbf_id'] = null;
        }

        $validated['last_purchase_price'] = (float) ($validated['last_purchase_price'] ?? 0);
        $validated['last_hpp'] = (float) ($validated['last_hpp'] ?? $validated['last_purchase_price']);

        // Auto-calculate selling price if HPP given and selling price not given
        if ($validated['last_hpp'] > 0 && empty($validated['selling_price'])) {
            $margin = $validated['custom_margin'] ?? null;
            if ($margin === null && ! empty($validated['category_id'])) {
                $category = Category::find($validated['category_id']);
                $margin = $category ? $category->default_margin : null;
            }
            if ($margin === null) {
                $margin = (float) Setting::get('default_margin', 20.00);
            }
            $rawPrice = $validated['last_hpp'] * (1 + ($margin / 100));
            $rounding = (int) Setting::get('selling_price_rounding', 0);
            $validated['selling_price'] = ($rounding > 1) ? ceil($rawPrice / $rounding) * $rounding : round($rawPrice, 2);
        }

        $product = Product::create($validated);

        // Sync Base Unit & Satuan Kemasan Bertingkat
        $this->syncProductUnits($product, $request);

        return redirect()->route('products.index')->with('success', 'Master obat / produk berhasil ditambahkan.');
    }

    public function show(Product $product): View
    {
        $product->load([
            'category',
            'unit',
            'consignorPbf',
            'productUnits.unit',
            'batches' => function ($q) {
                $q->orderBy('expired_date', 'asc');
            },
            'purchaseItems.purchase.pbf',
            'stockMovements' => function ($q) {
                $q->with(['unit', 'productBatch', 'user'])->take(50);
            },
        ]);

        return view('products.show', compact('product'));
    }

    public function edit(Product $product): View
    {
        $product->load(['productUnits.unit']);
        $categories = Category::orderBy('name', 'asc')->get();
        $units = Unit::orderBy('name', 'asc')->get();
        $pbfs = Pbf::where('is_active', true)->orderBy('name', 'asc')->get();
        $defaultApotekMargin = (float) Setting::get('default_margin', 20.00);
        $defaultForeignerMarkup = (float) Setting::get('foreigner_markup_percent', 50.00);
        $sellingPriceRounding = (int) Setting::get('selling_price_rounding', 500);

        return view('products.edit', compact('product', 'categories', 'units', 'pbfs', 'defaultApotekMargin', 'defaultForeignerMarkup', 'sellingPriceRounding'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:products,code,'.$product->id],
            'barcode' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'custom_margin' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'last_purchase_price' => ['nullable', 'numeric', 'min:0'],
            'last_hpp' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'foreigner_price' => ['nullable', 'numeric', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'is_consignment' => ['sometimes', 'boolean'],
            'consignor_pbf_id' => ['nullable', 'exists:pbfs,id'],
            'is_active' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string'],
            'multi_units.*.unit_id' => ['nullable', 'exists:units,id'],
            'multi_units.*.barcode' => ['nullable', 'string', 'max:50'],
            'multi_units.*.conversion_factor' => ['nullable', 'integer', 'min:2'],
            'multi_units.*.selling_price' => ['nullable', 'numeric', 'min:0'],
            'multi_units.*.foreigner_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_consignment'] = $request->boolean('is_consignment', false);
        if (! $validated['is_consignment']) {
            $validated['consignor_pbf_id'] = null;
        }

        $product->update($validated);

        // Sync Base Unit & Satuan Kemasan Bertingkat
        $this->syncProductUnits($product, $request);

        return redirect()->route('products.index')->with('success', 'Data produk berhasil diperbarui.');
    }

    /**
     * Helper to sync multi-level packaging units
     */
    protected function syncProductUnits(Product $product, Request $request): void
    {
        $product->productUnits()->delete();

        // 1. Always ensure base unit is saved with conversion_factor = 1 and product barcode
        if ($product->unit_id) {
            $product->productUnits()->create([
                'unit_id' => $product->unit_id,
                'barcode' => $product->barcode,
                'conversion_factor' => 1,
                'selling_price' => $product->selling_price,
                'foreigner_price' => $product->foreigner_price,
                'is_base' => true,
            ]);
        }

        // 2. Save higher tier units (Strip, Dus, etc.)
        if ($request->has('multi_units') && is_array($request->input('multi_units'))) {
            $seenUnitIds = [$product->unit_id];
            foreach ($request->input('multi_units') as $mu) {
                $uId = ! empty($mu['unit_id']) ? (int) $mu['unit_id'] : null;
                $factor = ! empty($mu['conversion_factor']) ? (int) $mu['conversion_factor'] : 1;
                $barcode = ! empty($mu['barcode']) ? trim($mu['barcode']) : null;
                $sellPrice = isset($mu['selling_price']) && $mu['selling_price'] !== '' ? (float) $mu['selling_price'] : null;
                $forPrice = isset($mu['foreigner_price']) && $mu['foreigner_price'] !== '' ? (float) $mu['foreigner_price'] : null;

                if (! $uId || in_array($uId, $seenUnitIds) || $factor <= 1) {
                    continue;
                }

                $seenUnitIds[] = $uId;
                $product->productUnits()->create([
                    'unit_id' => $uId,
                    'barcode' => $barcode,
                    'conversion_factor' => $factor,
                    'selling_price' => $sellPrice,
                    'foreigner_price' => $forPrice,
                    'is_base' => false,
                ]);
            }
        }
    }

    public function updateMargin(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'custom_margin' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'recalculate_selling_price' => ['sometimes', 'boolean'],
        ]);

        $customMargin = $validated['custom_margin'] ?? null;
        $product->custom_margin = (is_numeric($customMargin)) ? (float) $customMargin : null;

        if ($request->boolean('recalculate_selling_price') && $product->last_hpp > 0) {
            $effectiveMargin = $product->effective_margin;
            $rawPrice = $product->last_hpp * (1 + ($effectiveMargin / 100));
            $rounding = (int) Setting::get('selling_price_rounding', 0);
            $product->selling_price = ($rounding > 1) ? ceil($rawPrice / $rounding) * $rounding : round($rawPrice, 2);
        }

        $product->save();

        return back()->with('success', "Margin untuk {$product->name} berhasil diperbarui.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->batches()->where('stock', '>', 0)->count() > 0) {
            return back()->with('error', 'Produk tidak dapat dihapus karena masih memiliki stok batch aktif.');
        }

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Produk berhasil dihapus.');
    }

    public function apiSearch(Request $request): JsonResponse
    {
        $term = $request->query('q', '');
        $products = Product::where('is_active', true)
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%")
                    ->orWhere('barcode', 'like', "%{$term}%")
                    ->orWhereHas('productUnits', function ($sub) use ($term) {
                        $sub->where('barcode', 'like', "%{$term}%");
                    });
            })
            ->with(['category', 'unit', 'consignorPbf', 'productUnits.unit'])
            ->limit(25)
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'code' => $p->code,
                    'name' => $p->name,
                    'unit_id' => $p->unit_id,
                    'unit_name' => $p->unit?->name ?? 'Pcs',
                    'category_name' => $p->category?->name ?? 'Umum',
                    'effective_margin' => $p->effective_margin,
                    'last_purchase_price' => (float) $p->last_purchase_price,
                    'last_hpp' => (float) $p->last_hpp,
                    'selling_price' => (float) $p->selling_price,
                    'foreigner_price' => (float) $p->effective_foreigner_price,
                    'current_stock' => $p->current_stock,
                    'available_units' => $p->available_units,
                    'formatted_stock' => $p->formatted_stock_breakdown,
                    'is_consignment' => (bool) $p->is_consignment,
                    'consignor_pbf_name' => $p->consignorPbf?->name,
                ];
            });

        return response()->json($products);
    }
}
