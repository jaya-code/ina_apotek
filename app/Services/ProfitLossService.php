<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Sale;
use Carbon\Carbon;

class ProfitLossService
{
    /**
     * Get Profit & Loss report data based on date filter
     *
     * @param  string  $filterType  'daily', 'monthly', 'yearly', 'custom'
     */
    public function getProfitLossData(
        string $filterType = 'monthly',
        ?string $startDate = null,
        ?string $endDate = null
    ): array {
        $dates = $this->resolveDateRange($filterType, $startDate, $endDate);
        $start = $dates['start'];
        $end = $dates['end'];

        // 1. Sales & Gross Profit
        $salesQuery = Sale::with('items.product')
            ->whereBetween('transaction_date', [
                $start->copy()->startOfDay(),
                $end->copy()->endOfDay(),
            ]);

        $totalSales = (float) (clone $salesQuery)->sum('total_amount');
        $totalHpp = (float) (clone $salesQuery)->sum('total_hpp');
        $grossProfit = (float) (clone $salesQuery)->sum('gross_profit');
        $totalSalesDiscount = (float) (clone $salesQuery)->sum('discount_amount');
        $salesCount = (clone $salesQuery)->count();

        // 2. Expenses (Fixed & Operational)
        $expensesQuery = Expense::whereDate('expense_date', '>=', $start->copy()->toDateString())
            ->whereDate('expense_date', '<=', $end->copy()->toDateString());

        $fixedExpenses = (float) (clone $expensesQuery)->where('type', 'fixed')->sum('amount');
        $operationalExpenses = (float) (clone $expensesQuery)->where('type', 'operational')->sum('amount');
        $totalExpenses = $fixedExpenses + $operationalExpenses;

        $expensesGrouped = (clone $expensesQuery)
            ->selectRaw('category, type, SUM(amount) as total')
            ->groupBy('category', 'type')
            ->orderBy('total', 'desc')
            ->get();

        // 3. Net Profit = Gross Profit - Total Expenses
        $netProfit = $grossProfit - $totalExpenses;
        $netProfitMargin = $totalSales > 0 ? round(($netProfit / $totalSales) * 100, 2) : 0;
        $grossProfitMargin = $totalSales > 0 ? round(($grossProfit / $totalSales) * 100, 2) : 0;

        // 4. Sales breakdown for chart / daily trend
        $salesList = $salesQuery->orderBy('transaction_date', 'asc')->get();
        $expensesList = $expensesQuery->orderBy('expense_date', 'asc')->get();

        return [
            'filter_type' => $filterType,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'period_label' => $this->formatPeriodLabel($filterType, $start, $end),
            'summary' => [
                'total_sales' => $totalSales,
                'total_hpp' => $totalHpp,
                'gross_profit' => $grossProfit,
                'gross_profit_margin' => $grossProfitMargin,
                'total_sales_discount' => $totalSalesDiscount,
                'fixed_expenses' => $fixedExpenses,
                'operational_expenses' => $operationalExpenses,
                'total_expenses' => $totalExpenses,
                'net_profit' => $netProfit,
                'net_profit_margin' => $netProfitMargin,
                'sales_count' => $salesCount,
            ],
            'expenses_grouped' => $expensesGrouped,
            'sales_list' => $salesList,
            'expenses_list' => $expensesList,
        ];
    }

    /**
     * Resolve start and end Carbon dates based on filter type
     */
    protected function resolveDateRange(string $filterType, ?string $startDate, ?string $endDate): array
    {
        $now = Carbon::now();

        switch ($filterType) {
            case 'daily':
                $target = $startDate ? Carbon::parse($startDate) : $now;

                return ['start' => $target->copy()->startOfDay(), 'end' => $target->copy()->endOfDay()];

            case 'yearly':
                $year = $startDate ? Carbon::parse($startDate)->year : $now->year;

                return [
                    'start' => Carbon::createFromDate($year, 1, 1)->startOfDay(),
                    'end' => Carbon::createFromDate($year, 12, 31)->endOfDay(),
                ];

            case 'custom':
                $start = $startDate ? Carbon::parse($startDate) : $now->copy()->startOfMonth();
                $end = $endDate ? Carbon::parse($endDate) : $now->copy()->endOfMonth();

                return ['start' => $start->startOfDay(), 'end' => $end->endOfDay()];

            case 'monthly':
            default:
                $target = $startDate ? Carbon::parse($startDate) : $now;

                return ['start' => $target->copy()->startOfMonth(), 'end' => $target->copy()->endOfMonth()];
        }
    }

    /**
     * Format a human-readable period label
     */
    protected function formatPeriodLabel(string $filterType, Carbon $start, Carbon $end): string
    {
        return match ($filterType) {
            'daily' => 'Harian: '.$start->translatedFormat('d F Y'),
            'yearly' => 'Tahun: '.$start->format('Y'),
            'custom' => 'Periode: '.$start->translatedFormat('d M Y').' s/d '.$end->translatedFormat('d M Y'),
            default => 'Bulan: '.$start->translatedFormat('F Y'),
        };
    }
}
