<?php

namespace App\Http\Controllers;

use App\Models\Pbf;
use App\Models\SaleItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ConsignmentReportController extends Controller
{
    public function index(Request $request): View
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $selectedPbfId = $request->input('pbf_id');

        $pbfs = Pbf::orderBy('name', 'asc')->get();

        $query = SaleItem::whereHas('product', function ($q) use ($selectedPbfId) {
            $q->where('is_consignment', true);
            if ($selectedPbfId) {
                $q->where('consignor_pbf_id', $selectedPbfId);
            }
        })
            ->whereHas('sale', function ($q) use ($startDate, $endDate) {
                $q->whereDate('transaction_date', '>=', $startDate)
                    ->whereDate('transaction_date', '<=', $endDate);
            })
            ->with(['product.consignorPbf', 'sale', 'batch']);

        $items = $query->get();

        // Group by Consignor PBF
        $groupedByPbf = $items->groupBy(function ($item) {
            return $item->product->consignor_pbf_id ?? 0;
        });

        $reportData = [];
        $grandTotalQty = 0;
        $grandTotalHpp = 0;
        $grandTotalSales = 0;

        foreach ($groupedByPbf as $pbfId => $pbfItems) {
            $pbfObj = $pbfItems->first()->product->consignorPbf ?? null;
            $pbfName = $pbfObj ? $pbfObj->name : 'PBF Tidak Terdefinisi';
            $pbfCode = $pbfObj ? $pbfObj->code : '-';

            $totalQty = $pbfItems->sum('qty');
            $totalHpp = $pbfItems->sum('subtotal_hpp');
            $totalSales = $pbfItems->sum('subtotal');
            $totalProfit = $totalSales - $totalHpp;

            $grandTotalQty += $totalQty;
            $grandTotalHpp += $totalHpp;
            $grandTotalSales += $totalSales;

            $reportData[] = [
                'pbf_id' => $pbfId,
                'pbf_name' => $pbfName,
                'pbf_code' => $pbfCode,
                'pbf' => $pbfObj,
                'total_qty' => $totalQty,
                'total_hpp' => $totalHpp,
                'total_sales' => $totalSales,
                'total_profit' => $totalProfit,
                'items' => $pbfItems,
            ];
        }

        $summary = [
            'grand_total_qty' => $grandTotalQty,
            'grand_total_hpp' => $grandTotalHpp,
            'grand_total_sales' => $grandTotalSales,
            'grand_total_profit' => $grandTotalSales - $grandTotalHpp,
        ];

        return view('reports.consignment_billing', compact(
            'startDate',
            'endDate',
            'selectedPbfId',
            'pbfs',
            'reportData',
            'summary'
        ));
    }

    public function print(Request $request): View
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $selectedPbfId = $request->input('pbf_id');

        $query = SaleItem::whereHas('product', function ($q) use ($selectedPbfId) {
            $q->where('is_consignment', true);
            if ($selectedPbfId) {
                $q->where('consignor_pbf_id', $selectedPbfId);
            }
        })
            ->whereHas('sale', function ($q) use ($startDate, $endDate) {
                $q->whereDate('transaction_date', '>=', $startDate)
                    ->whereDate('transaction_date', '<=', $endDate);
            })
            ->with(['product.consignorPbf', 'sale', 'batch']);

        $items = $query->get();

        $groupedByPbf = $items->groupBy(function ($item) {
            return $item->product->consignor_pbf_id ?? 0;
        });

        $reportData = [];
        $grandTotalQty = 0;
        $grandTotalHpp = 0;
        $grandTotalSales = 0;

        foreach ($groupedByPbf as $pbfId => $pbfItems) {
            $pbfObj = $pbfItems->first()->product->consignorPbf ?? null;
            $pbfName = $pbfObj ? $pbfObj->name : 'PBF Tidak Terdefinisi';
            $pbfCode = $pbfObj ? $pbfObj->code : '-';

            $totalQty = $pbfItems->sum('qty');
            $totalHpp = $pbfItems->sum('subtotal_hpp');
            $totalSales = $pbfItems->sum('subtotal');

            $grandTotalQty += $totalQty;
            $grandTotalHpp += $totalHpp;
            $grandTotalSales += $totalSales;

            $reportData[] = [
                'pbf_name' => $pbfName,
                'pbf_code' => $pbfCode,
                'pbf' => $pbfObj,
                'total_qty' => $totalQty,
                'total_hpp' => $totalHpp,
                'total_sales' => $totalSales,
                'total_profit' => $totalSales - $totalHpp,
                'items' => $pbfItems,
            ];
        }

        $summary = [
            'grand_total_qty' => $grandTotalQty,
            'grand_total_hpp' => $grandTotalHpp,
            'grand_total_sales' => $grandTotalSales,
            'grand_total_profit' => $grandTotalSales - $grandTotalHpp,
        ];

        return view('reports.consignment_billing_print', compact(
            'startDate',
            'endDate',
            'reportData',
            'summary'
        ));
    }

    public function exportExcel(Request $request): Response
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $selectedPbfId = $request->input('pbf_id');

        $query = SaleItem::whereHas('product', function ($q) use ($selectedPbfId) {
            $q->where('is_consignment', true);
            if ($selectedPbfId) {
                $q->where('consignor_pbf_id', $selectedPbfId);
            }
        })
            ->whereHas('sale', function ($q) use ($startDate, $endDate) {
                $q->whereDate('transaction_date', '>=', $startDate)
                    ->whereDate('transaction_date', '<=', $endDate);
            })
            ->with(['product.consignorPbf', 'sale', 'batch']);

        $items = $query->get();

        $filename = 'Laporan_Tagihan_Konsinyasi_'.date('Ymd_His').'.csv';
        $output = fopen('php://temp', 'r+');

        // UTF-8 BOM
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        fputcsv($output, ['REKAPITULASI TAGIHAN PRODUK KONSINYASI PBF']);
        fputcsv($output, ['Periode:', $startDate.' s/d '.$endDate]);
        fputcsv($output, ['Tanggal Cetak:', date('d/m/Y H:i:s')]);
        fputcsv($output, []);

        fputcsv($output, ['No. Nota POS', 'Tanggal Trax', 'Nama PBF Penitip', 'Kode Produk', 'Nama Produk', 'Batch', 'Qty Terjual', 'HPP Satuan (Rp)', 'Harga Jual (Rp)', 'Total Tagihan HPP (Rp)', 'Total Omset (Rp)', 'Laba Apotek (Rp)']);

        $totalHppSum = 0;
        $totalSalesSum = 0;
        $totalQtySum = 0;

        foreach ($items as $item) {
            $pbfName = $item->product->consignorPbf?->name ?? 'PBF Tidak Terdefinisi';
            $pbfCode = $item->product->code ?? '-';
            $batchNo = $item->batch?->batch_no ?? '-';

            $totalHppSum += $item->subtotal_hpp;
            $totalSalesSum += $item->subtotal;
            $totalQtySum += $item->qty;

            fputcsv($output, [
                $item->sale?->receipt_number,
                $item->sale?->transaction_date?->format('d/m/Y H:i'),
                $pbfName,
                $pbfCode,
                $item->product?->name,
                $batchNo,
                $item->qty,
                number_format($item->hpp, 2, ',', '.'),
                number_format($item->price, 2, ',', '.'),
                number_format($item->subtotal_hpp, 2, ',', '.'),
                number_format($item->subtotal, 2, ',', '.'),
                number_format($item->subtotal_profit, 2, ',', '.'),
            ]);
        }

        fputcsv($output, []);
        fputcsv($output, ['TOTAL KESELURUHAN', '', '', '', '', '', $totalQtySum, '', '', number_format($totalHppSum, 2, ',', '.'), number_format($totalSalesSum, 2, ',', '.'), number_format($totalSalesSum - $totalHppSum, 2, ',', '.')]);

        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);

        return response($csvContent, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
