<?php

namespace App\Http\Controllers;

use App\Services\ProfitLossService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ProfitLossController extends Controller
{
    public function __construct(
        protected ProfitLossService $profitLossService
    ) {}

    public function index(Request $request): View
    {
        $filterType = $request->input('filter_type', 'monthly');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $data = $this->profitLossService->getProfitLossData($filterType, $startDate, $endDate);

        return view('reports.profit_loss', compact('data'));
    }

    public function print(Request $request): View
    {
        $filterType = $request->input('filter_type', 'monthly');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $data = $this->profitLossService->getProfitLossData($filterType, $startDate, $endDate);

        return view('reports.profit_loss_print', compact('data'));
    }

    public function exportExcel(Request $request): Response
    {
        $filterType = $request->input('filter_type', 'monthly');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $data = $this->profitLossService->getProfitLossData($filterType, $startDate, $endDate);

        $filename = 'Laporan_Laba_Rugi_'.date('Ymd_His').'.csv';

        $output = fopen('php://temp', 'r+');

        // UTF-8 BOM for Excel compatibility
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        fputcsv($output, ['LAPORAN LABA RUGI APOTEK']);
        fputcsv($output, ['Periode:', $data['period_label']]);
        fputcsv($output, ['Tanggal Cetak:', date('d/m/Y H:i:s')]);
        fputcsv($output, []);

        fputcsv($output, ['KOMPONEN KEUANGAN', 'NILAI (RP)', 'PERSENTASE']);
        fputcsv($output, ['A. PENDAPATAN OPERASIONAL', '', '']);
        fputcsv($output, ['Total Penjualan Kotor', number_format($data['summary']['total_sales'] + $data['summary']['total_sales_discount'], 2, ',', '.'), '100%']);
        fputcsv($output, ['Diskon Penjualan', '-'.number_format($data['summary']['total_sales_discount'], 2, ',', '.'), '']);
        fputcsv($output, ['Total Penjualan Bersih', number_format($data['summary']['total_sales'], 2, ',', '.'), '100%']);
        fputcsv($output, []);

        fputcsv($output, ['B. HARGA POKOK PENJUALAN (HPP)', '', '']);
        fputcsv($output, ['Total HPP Obat Terjual', '-'.number_format($data['summary']['total_hpp'], 2, ',', '.'), $data['summary']['total_sales'] > 0 ? round(($data['summary']['total_hpp'] / $data['summary']['total_sales']) * 100, 2).'%' : '0%']);
        fputcsv($output, ['LABA KOTOR (GROSS PROFIT)', number_format($data['summary']['gross_profit'], 2, ',', '.'), $data['summary']['gross_profit_margin'].'%']);
        fputcsv($output, []);

        fputcsv($output, ['C. BIAYA OPERASIONAL & BIAYA TETAP', '', '']);
        foreach ($data['expenses_grouped'] as $exp) {
            fputcsv($output, ['- '.$exp->category.' ('.($exp->type === 'fixed' ? 'Biaya Tetap' : 'Biaya Variabel').')', '-'.number_format($exp->total, 2, ',', '.'), '']);
        }
        fputcsv($output, ['Total Biaya Tetap', '-'.number_format($data['summary']['fixed_expenses'], 2, ',', '.'), '']);
        fputcsv($output, ['Total Biaya Operasional/Variabel', '-'.number_format($data['summary']['operational_expenses'], 2, ',', '.'), '']);
        fputcsv($output, ['TOTAL BIAYA PENGELUARAN', '-'.number_format($data['summary']['total_expenses'], 2, ',', '.'), '']);
        fputcsv($output, []);

        fputcsv($output, ['D. LABA BERSIH (NET PROFIT)', number_format($data['summary']['net_profit'], 2, ',', '.'), $data['summary']['net_profit_margin'].'%']);

        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);

        return response($csvContent, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
