<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Shift;
use App\Services\StockMovementService;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $query = Sale::with(['items.product', 'user', 'shift']);

        $user = auth()->user();
        $activeShift = null;

        // Kasir HANYA dapat melihat riwayat transaksi pada shift yang sedang aktif
        if ($user && $user->isKasir()) {
            $activeShift = $user->activeShift();

            if ($activeShift) {
                $query->where('shift_id', $activeShift->id);
            } else {
                // Jika tidak ada shift aktif berjalan, tidak tampilkan transaksi
                $query->whereRaw('1 = 0');
            }
        } elseif ($request->filled('shift_id')) {
            $query->where('shift_id', $request->input('shift_id'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('receipt_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('transaction_date', [
                Carbon::parse($request->input('start_date'))->startOfDay(),
                Carbon::parse($request->input('end_date'))->endOfDay(),
            ]);
        }

        $sales = $query->orderBy('transaction_date', 'desc')->paginate(15)->withQueryString();

        return view('sales.index', compact('sales', 'activeShift'));
    }

    public function create(): View
    {
        $products = Product::where('is_active', true)
            ->with([
                'category',
                'unit',
                'productUnits.unit',
                'batches' => function ($q) {
                    $q->where('stock', '>', 0)->orderBy('expired_date', 'asc');
                },
            ])
            ->orderBy('name', 'asc')
            ->get();

        $activeShift = auth()->user()?->activeShift();
        $receiptNumber = Sale::generateReceiptNumber();
        $submissionToken = (string) Str::uuid();

        return view('sales.create', compact('products', 'receiptNumber', 'submissionToken', 'activeShift'));
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->has('paid_amount')) {
            $rawPaid = (string) $request->input('paid_amount');
            $cleanedPaid = preg_replace('/[^0-9.]/', '', str_replace(',', '.', str_replace('.', '', $rawPaid)));
            $request->merge(['paid_amount' => $cleanedPaid !== '' ? (float) $cleanedPaid : 0]);
        }

        if ($request->has('discount_amount')) {
            $rawDisc = (string) $request->input('discount_amount');
            $cleanedDisc = preg_replace('/[^0-9.]/', '', str_replace(',', '.', str_replace('.', '', $rawDisc)));
            $request->merge(['discount_amount' => $cleanedDisc !== '' ? (float) $cleanedDisc : 0]);
        }

        $validated = $request->validate([
            'receipt_number' => ['nullable', 'string'],
            'submission_token' => ['nullable', 'string', 'max:64'],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'phone_country_code' => ['nullable', 'string', 'max:10'],
            'customer_type' => ['nullable', 'in:regular,foreigner'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:cash,transfer,qris'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.unit_id' => ['nullable', 'exists:units,id'],
            'items.*.conversion_factor' => ['nullable', 'integer', 'min:1'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $activeShift = auth()->user()?->activeShift();
        if (! $activeShift) {
            throw ValidationException::withMessages([
                'shift' => ['Transaksi tidak dapat dilakukan: Anda belum membuka shift kasir hari ini. Silakan buka shift kasir terlebih dahulu.'],
            ]);
        }

        $submissionToken = $validated['submission_token'] ?? null;
        if ($submissionToken && ($existingSale = Sale::where('submission_token', $submissionToken)->first())) {
            return $this->redirectToAlreadySavedSale($existingSale);
        }

        try {
            $sale = $this->storeSale($validated, $activeShift, $submissionToken);
        } catch (UniqueConstraintViolationException $exception) {
            $existingSale = $submissionToken ? Sale::where('submission_token', $submissionToken)->first() : null;
            if (! $existingSale) {
                throw $exception;
            }

            return $this->redirectToAlreadySavedSale($existingSale);
        }

        return redirect()->route('sales.show', $sale->id)->with('success', 'Transaksi penjualan berhasil disimpan.');
    }

    /**
     * Redirect a repeated submission of the same POS form to the sale it already created.
     */
    private function redirectToAlreadySavedSale(Sale $sale): RedirectResponse
    {
        return redirect()->route('sales.show', $sale->id)
            ->with('success', "Transaksi ini sudah tersimpan sebelumnya dengan nomor struk {$sale->receipt_number}. Tidak dicatat ulang.");
    }

    /**
     * Persist the sale, deducting batch stock FEFO inside a single locked transaction.
     *
     * @param  array<string, mixed>  $validated
     */
    private function storeSale(array $validated, Shift $activeShift, ?string $submissionToken): Sale
    {
        return DB::transaction(function () use ($validated, $activeShift, $submissionToken) {
            // Guarantee unique receipt number
            $receiptNumber = $validated['receipt_number'] ?? null;
            if (empty($receiptNumber) || Sale::where('receipt_number', $receiptNumber)->exists()) {
                $receiptNumber = Sale::generateReceiptNumber();
            }
            $totalAmount = 0;
            $totalHpp = 0;
            $itemsToCreate = [];

            foreach ($validated['items'] as $itemData) {
                $product = Product::lockForUpdate()->findOrFail($itemData['product_id']);
                $qtySold = (int) $itemData['qty'];
                $unitId = $itemData['unit_id'] ?? null;
                $conversionFactor = (int) ($itemData['conversion_factor'] ?? 0);

                if ($conversionFactor <= 0) {
                    if ($unitId) {
                        $pu = ProductUnit::where('product_id', $product->id)
                            ->where('unit_id', $unitId)
                            ->first();
                        $conversionFactor = $pu ? (int) $pu->conversion_factor : 1;
                    } else {
                        $conversionFactor = 1;
                    }
                }
                $conversionFactor = max(1, $conversionFactor);
                $totalBaseQtyNeeded = $qtySold * $conversionFactor;

                $price = (float) $itemData['price'];
                $itemDiscount = (float) ($itemData['discount_amount'] ?? 0);
                $lineSubtotal = max(0, ($price * $qtySold) - $itemDiscount);

                // FEFO Batch Allocation (stok batch dalam satuan terkecil)
                $batches = ProductBatch::where('product_id', $product->id)
                    ->where('stock', '>', 0)
                    ->orderBy('expired_date', 'asc')
                    ->lockForUpdate()
                    ->get();

                $remainingBaseQty = $totalBaseQtyNeeded;
                $currentRunningStock = (int) $product->current_stock;

                foreach ($batches as $batch) {
                    if ($remainingBaseQty <= 0) {
                        break;
                    }

                    $deductBase = min($batch->stock, $remainingBaseQty);
                    $batch->stock -= $deductBase;
                    $batch->save();

                    $ratio = $deductBase / $totalBaseQtyNeeded;
                    $subtotal = round($lineSubtotal * $ratio, 2);
                    $subtotalHpp = round($batch->hpp * $deductBase, 2);
                    $subtotalProfit = $subtotal - $subtotalHpp;

                    $itemStockBefore = $currentRunningStock;
                    $currentRunningStock -= $deductBase;
                    $itemStockAfter = $currentRunningStock;

                    $itemsToCreate[] = [
                        'product_id' => $product->id,
                        'product_batch_id' => $batch->id,
                        'unit_id' => $unitId,
                        'qty' => $qtySold,
                        'conversion_factor' => $conversionFactor,
                        'base_qty' => $deductBase,
                        'price' => $price,
                        'hpp' => $batch->hpp * $conversionFactor,
                        'discount_amount' => round($itemDiscount * $ratio, 2),
                        'subtotal' => $subtotal,
                        'subtotal_hpp' => $subtotalHpp,
                        'subtotal_profit' => $subtotalProfit,
                        'stock_before' => $itemStockBefore,
                        'stock_after' => $itemStockAfter,
                    ];

                    $totalAmount += $subtotal;
                    $totalHpp += $subtotalHpp;
                    $remainingBaseQty -= $deductBase;
                }

                // If no batch available or leftover qty
                if ($remainingBaseQty > 0) {
                    $ratio = $remainingBaseQty / $totalBaseQtyNeeded;
                    $subtotal = round($lineSubtotal * $ratio, 2);
                    $fallbackBaseHpp = $product->last_hpp > 0 ? $product->last_hpp : (($price / $conversionFactor) * 0.8);
                    $subtotalHpp = round($fallbackBaseHpp * $remainingBaseQty, 2);
                    $subtotalProfit = $subtotal - $subtotalHpp;

                    $itemStockBefore = $currentRunningStock;
                    $currentRunningStock -= $remainingBaseQty;
                    $itemStockAfter = $currentRunningStock;

                    $itemsToCreate[] = [
                        'product_id' => $product->id,
                        'product_batch_id' => null,
                        'unit_id' => $unitId,
                        'qty' => $qtySold,
                        'conversion_factor' => $conversionFactor,
                        'base_qty' => $remainingBaseQty,
                        'price' => $price,
                        'hpp' => $fallbackBaseHpp * $conversionFactor,
                        'discount_amount' => round($itemDiscount * $ratio, 2),
                        'subtotal' => $subtotal,
                        'subtotal_hpp' => $subtotalHpp,
                        'subtotal_profit' => $subtotalProfit,
                        'stock_before' => $itemStockBefore,
                        'stock_after' => $itemStockAfter,
                    ];

                    $totalAmount += $subtotal;
                    $totalHpp += $subtotalHpp;

                    // Buat stok menjadi minus jika stok 0 atau kuantitas melebihi stok batch yang ada
                    $product->current_stock = min(0, (int) $product->current_stock) - $remainingBaseQty;
                    $product->save();
                } else {
                    $product->syncStock();
                }
            }

            $discountAmount = (float) ($validated['discount_amount'] ?? 0);
            $finalTotal = max(0, $totalAmount - $discountAmount);
            $grossProfit = $finalTotal - $totalHpp;
            $paidAmount = (float) $validated['paid_amount'];

            if ($paidAmount < $finalTotal) {
                throw ValidationException::withMessages([
                    'paid_amount' => [
                        'Transaksi gagal: Jumlah uang yang dibayarkan (Rp '.number_format($paidAmount, 0, ',', '.').') kurang dari total tagihan / grand total (Rp '.number_format($finalTotal, 0, ',', '.').').',
                    ],
                ]);
            }

            $changeAmount = max(0, $paidAmount - $finalTotal);

            $rawPhone = $validated['customer_phone'] ?? null;
            $countryCode = $validated['phone_country_code'] ?? '+62';
            $formattedPhone = null;

            if (! empty($rawPhone)) {
                $rawPhone = trim($rawPhone);
                if (str_starts_with($rawPhone, '+')) {
                    $digits = preg_replace('/[^0-9]/', '', $rawPhone);
                    $formattedPhone = ! empty($digits) ? "+{$digits}" : null;
                } else {
                    $digits = preg_replace('/[^0-9]/', '', $rawPhone);
                    if (! empty($digits)) {
                        $cleanCountryCode = preg_replace('/[^0-9]/', '', (string) $countryCode);
                        if (empty($cleanCountryCode)) {
                            $cleanCountryCode = '62';
                        }
                        if (str_starts_with($digits, '0')) {
                            $digits = substr($digits, 1);
                        }
                        if (str_starts_with($digits, $cleanCountryCode)) {
                            $formattedPhone = "+{$digits}";
                        } else {
                            $formattedPhone = "+{$cleanCountryCode}{$digits}";
                        }
                    }
                }
            }

            $sale = Sale::create([
                'user_id' => auth()->id(),
                'shift_id' => $activeShift?->id,
                'receipt_number' => $receiptNumber,
                'submission_token' => $submissionToken,
                'transaction_date' => Carbon::now(),
                'customer_name' => $validated['customer_name'] ?? 'Umum',
                'customer_phone' => $formattedPhone,
                'customer_type' => $validated['customer_type'] ?? 'regular',
                'total_amount' => $finalTotal,
                'total_hpp' => $totalHpp,
                'gross_profit' => $grossProfit,
                'discount_amount' => $discountAmount,
                'payment_method' => $validated['payment_method'],
                'paid_amount' => $paidAmount,
                'change_amount' => $changeAmount,
                'notes' => $validated['notes'] ?? null,
            ]);

            $movementService = app(StockMovementService::class);
            foreach ($itemsToCreate as $itemDataToSave) {
                $stockBefore = $itemDataToSave['stock_before'] ?? null;
                $stockAfter = $itemDataToSave['stock_after'] ?? null;
                unset($itemDataToSave['stock_before'], $itemDataToSave['stock_after']);

                $itemDataToSave['sale_id'] = $sale->id;
                $createdSaleItem = SaleItem::create($itemDataToSave);

                // Catat riwayat pergerakan stok keluar (POS)
                $movementService->recordSaleItem(
                    $sale,
                    $createdSaleItem,
                    $stockBefore,
                    $stockAfter
                );
            }

            if ($activeShift) {
                $activeShift->recalculateTotals();
            }

            return $sale;
        });
    }

    public function show(Sale $sale): View
    {
        $sale->load(['user', 'items.product', 'items.batch', 'items.unit']);

        return view('sales.show', compact('sale'));
    }

    public function print(Sale $sale): View
    {
        $sale->load(['user', 'items.product', 'items.batch', 'items.unit']);

        return view('sales.print', compact('sale'));
    }
}
