<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Pbf;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today();
        $thisMonthStart = Carbon::now()->startOfMonth();
        $thisMonthEnd = Carbon::now()->endOfMonth();

        // 1. Sales Metrics
        $todaySales = (float) Sale::where('transaction_date', '>=', $today->copy()->format('Y-m-d 00:00:00'))
            ->where('transaction_date', '<=', $today->copy()->format('Y-m-d 23:59:59'))
            ->sum('total_amount');
        $monthSales = (float) Sale::where('transaction_date', '>=', $thisMonthStart->copy()->format('Y-m-d 00:00:00'))
            ->where('transaction_date', '<=', $thisMonthEnd->copy()->format('Y-m-d 23:59:59'))
            ->sum('total_amount');
        $monthGrossProfit = (float) Sale::where('transaction_date', '>=', $thisMonthStart->copy()->format('Y-m-d 00:00:00'))
            ->where('transaction_date', '<=', $thisMonthEnd->copy()->format('Y-m-d 23:59:59'))
            ->sum('gross_profit');

        // 2. Expenses & Net Profit
        $monthExpenses = (float) Expense::where('expense_date', '>=', $thisMonthStart->copy()->format('Y-m-d'))
            ->where('expense_date', '<=', $thisMonthEnd->copy()->format('Y-m-d'))
            ->sum('amount');
        $monthNetProfit = $monthGrossProfit - $monthExpenses;

        // 3. Operational Metrics
        $totalPbfs = Pbf::where('is_active', true)->count();
        $totalProducts = Product::where('is_active', true)->count();
        $lowStockProducts = Product::where('is_active', true)->whereColumn('current_stock', '<=', 'min_stock')->count();

        $expiringBatches = ProductBatch::where('stock', '>', 0)
            ->where('expired_date', '>=', now())
            ->where('expired_date', '<=', now()->addDays(90))
            ->with('product')
            ->orderBy('expired_date', 'asc')
            ->take(5)
            ->get();

        $unpaidPurchases = Purchase::where('payment_status', 'unpaid')
            ->with('pbf')
            ->orderBy('due_date', 'asc')
            ->take(5)
            ->get();

        $recentSales = Sale::with('items.product')
            ->orderBy('transaction_date', 'desc')
            ->take(5)
            ->get();

        // 4. Monthly Chart Data (Last 6 Months)
        $chartLabels = [];
        $salesTrend = [];
        $profitTrend = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();

            $chartLabels[] = $month->translatedFormat('M Y');
            $salesSum = (float) Sale::whereBetween('transaction_date', [$start, $end])->sum('total_amount');
            $grossProfitSum = (float) Sale::whereBetween('transaction_date', [$start, $end])->sum('gross_profit');
            $expenseSum = (float) Expense::whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])->sum('amount');

            $salesTrend[] = $salesSum;
            $profitTrend[] = $grossProfitSum - $expenseSum;
        }

        return view('dashboard.index', compact(
            'todaySales',
            'monthSales',
            'monthGrossProfit',
            'monthExpenses',
            'monthNetProfit',
            'totalPbfs',
            'totalProducts',
            'lowStockProducts',
            'expiringBatches',
            'unpaidPurchases',
            'recentSales',
            'chartLabels',
            'salesTrend',
            'profitTrend'
        ));
    }
}
