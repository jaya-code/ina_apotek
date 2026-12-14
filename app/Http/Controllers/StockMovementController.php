<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    /**
     * Display a listing of stock movements with filtering and summary metrics.
     */
    public function index(Request $request): View
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->format('Y-m-d'));
        $productId = $request->input('product_id');
        $type = $request->input('type');
        $referenceType = $request->input('reference_type');
        $search = $request->input('q');

        $query = $this->buildFilteredQuery($startDate, $endDate, $productId, $type, $referenceType, $search);

        // Calculate summary metrics on filtered dataset
        $summaryQuery = clone $query;
        $totalIn = (int) (clone $summaryQuery)->where('type', 'in')->sum('base_qty');
        $totalOut = (int) (clone $summaryQuery)->where('type', 'out')->sum('base_qty');
        $netChange = $totalIn - $totalOut;
        $totalTransactions = (clone $summaryQuery)->count();

        // Paginate movements
        $movements = $query->with(['product.unit', 'productBatch', 'user', 'unit'])
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(25)
            ->withQueryString();

        $products = Product::where('is_active', true)->orderBy('name', 'asc')->get(['id', 'code', 'name']);
        $selectedProduct = $productId ? Product::with('unit')->find($productId) : null;

        return view('stock_movements.index', compact(
            'movements',
            'products',
            'selectedProduct',
            'startDate',
            'endDate',
            'productId',
            'type',
            'referenceType',
            'search',
            'totalIn',
            'totalOut',
            'netChange',
            'totalTransactions'
        ));
    }

    /**
     * Export filtered stock movements as CSV/Excel.
     */
    public function export(Request $request): Response
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->format('Y-m-d'));
        $productId = $request->input('product_id');
        $type = $request->input('type');
        $referenceType = $request->input('reference_type');
        $search = $request->input('q');

        $query = $this->buildFilteredQuery($startDate, $endDate, $productId, $type, $referenceType, $search);
        $movements = $query->with(['product.unit', 'productBatch', 'user', 'unit'])
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $filename = 'Laporan_Mutasi_Stok_'.date('Ymd_His').'.csv';
        $output = fopen('php://temp', 'r+');

        // Output UTF-8 BOM for Microsoft Excel compatibility
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        fputcsv($output, ['LAPORAN MUTASI & PERGERAKAN STOK OBAT']);
        fputcsv($output, ['Periode:', "{$startDate} s/d {$endDate}"]);
        fputcsv($output, ['Tanggal Cetak:', date('d/m/Y H:i:s')]);
        fputcsv($output, []);

        fputcsv($output, [
            'Tanggal & Waktu',
            'Kode Obat',
            'Nama Obat',
            'Tipe Mutasi',
            'Sumber Referensi',
            'No. Referensi',
            'Qty Transaksi',
            'Satuan',
            'Isi Konversi',
            'Qty Satuan Terkecil',
            'Satuan Dasar',
            'Stok Sebelum',
            'Stok Sesudah',
            'No. Batch',
            'Expired Date',
            'Petugas / Kasir',
            'Catatan / Keterangan',
        ]);

        $totalInSum = 0;
        $totalOutSum = 0;

        foreach ($movements as $m) {
            if ($m->type === 'in') {
                $totalInSum += $m->base_qty;
            } else {
                $totalOutSum += $m->base_qty;
            }

            fputcsv($output, [
                $m->date ? $m->date->format('d/m/Y H:i') : '-',
                $m->product?->code ?? '-',
                $m->product?->name ?? '-',
                $m->type === 'in' ? 'Masuk' : 'Keluar',
                $m->reference_type_label,
                $m->reference_number ?? '-',
                $m->qty,
                $m->unit?->name ?? ($m->product?->unit?->name ?? 'Pcs'),
                $m->conversion_factor,
                $m->base_qty,
                $m->product?->unit?->short_name ?? ($m->product?->unit?->name ?? 'pcs'),
                $m->stock_before !== null ? $m->stock_before : '-',
                $m->stock_after !== null ? $m->stock_after : '-',
                $m->productBatch?->batch_no ?? '-',
                $m->productBatch?->expired_date ? $m->productBatch->expired_date->format('d/m/Y') : '-',
                $m->user?->name ?? 'Sistem',
                $m->notes ?? '-',
            ]);
        }

        fputcsv($output, []);
        fputcsv($output, [
            'TOTAL MUTASI MASUK', '', '', '', '', '', '', '', '', $totalInSum,
        ]);
        fputcsv($output, [
            'TOTAL MUTASI KELUAR', '', '', '', '', '', '', '', '', $totalOutSum,
        ]);
        fputcsv($output, [
            'NET PERUBAHAN STOK', '', '', '', '', '', '', '', '', ($totalInSum - $totalOutSum),
        ]);

        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);

        return response($csvContent, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Display printable view for stock movements report.
     */
    public function print(Request $request): View
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->format('Y-m-d'));
        $productId = $request->input('product_id');
        $type = $request->input('type');
        $referenceType = $request->input('reference_type');
        $search = $request->input('q');

        $query = $this->buildFilteredQuery($startDate, $endDate, $productId, $type, $referenceType, $search);

        $summaryQuery = clone $query;
        $totalIn = (int) (clone $summaryQuery)->where('type', 'in')->sum('base_qty');
        $totalOut = (int) (clone $summaryQuery)->where('type', 'out')->sum('base_qty');
        $netChange = $totalIn - $totalOut;

        $movements = $query->with(['product.unit', 'productBatch', 'user', 'unit'])
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $selectedProduct = $productId ? Product::with('unit')->find($productId) : null;

        return view('stock_movements.print', compact(
            'movements',
            'selectedProduct',
            'startDate',
            'endDate',
            'totalIn',
            'totalOut',
            'netChange'
        ));
    }

    /**
     * Build standard filtered query for stock movements.
     */
    protected function buildFilteredQuery(
        ?string $startDate,
        ?string $endDate,
        mixed $productId,
        ?string $type,
        ?string $referenceType,
        ?string $search
    ) {
        $query = StockMovement::query();

        if ($startDate) {
            $query->whereDate('date', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('date', '<=', $endDate);
        }
        if ($productId) {
            $query->where('product_id', $productId);
        }
        if ($type && in_array($type, ['in', 'out'])) {
            $query->where('type', $type);
        }
        if ($referenceType && in_array($referenceType, ['purchase', 'sale', 'stock_opname', 'manual_adjustment'])) {
            $query->where('reference_type', $referenceType);
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%")
                            ->orWhere('barcode', 'like', "%{$search}%");
                    })
                    ->orWhereHas('productBatch', function ($bq) use ($search) {
                        $bq->where('batch_no', 'like', "%{$search}%");
                    });
            });
        }

        return $query;
    }
}
