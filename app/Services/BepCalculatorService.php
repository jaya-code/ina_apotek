<?php

namespace App\Services;

class BepCalculatorService
{
    /**
     * Calculate BEP metrics and chart series data
     *
     * @param array{
     *     fixed_costs: float|int,
     *     operational_costs: float|int,
     *     target_sales: float|int,
     *     target_units?: float|int|null,
     *     profit_margin?: float|int|null
     * } $input
     */
    public function calculate(array $input): array
    {
        $fixedCosts = max(0, (float) ($input['fixed_costs'] ?? 0));
        $operationalCosts = max(0, (float) ($input['operational_costs'] ?? 0));
        $targetSales = max(0, (float) ($input['target_sales'] ?? 0));
        $targetUnits = isset($input['target_units']) && (float) $input['target_units'] > 0 ? (float) $input['target_units'] : null;
        $profitMargin = isset($input['profit_margin']) && (float) $input['profit_margin'] > 0 ? (float) $input['profit_margin'] : 20.0;

        // 1. Gross Margin Ratio dari Margin Markup % Apotek
        // Markup M% -> Gross Margin Ratio = M / (100 + M)
        // Contoh: Margin 20% -> Gross Margin Ratio = 20 / 120 = 16.67%
        $grossMarginRatio = $profitMargin / (100 + $profitMargin);

        // 2. Rasio Biaya Variabel Operasional (Non-HPP) terhadap Target Omset
        $opCostRatio = ($targetSales > 0) ? ($operationalCosts / $targetSales) : 0;

        // 3. Net Contribution Margin Ratio (CMR)
        // CMR = Rasio Laba Kotor - Rasio Biaya Operasional Variabel
        $cmr = $grossMarginRatio - $opCostRatio;

        // Pastikan CMR positif minimal 0.5% (0.005) agar pembagian valid
        if ($cmr <= 0) {
            $cmr = 0.005; // Fallback jika biaya operasional variabel melebihi margin laba kotor
        }

        // 4. BEP dalam Rupiah = Biaya Tetap / CMR
        $bepRupiah = round($fixedCosts / $cmr, 0);

        // 5. BEP dalam Unit / Struk Transaksi
        $avgPrice = 0;
        $bepUnits = 0;

        if ($targetUnits && $targetUnits > 0 && $targetSales > 0) {
            $avgPrice = $targetSales / $targetUnits;
            $cmPerUnit = $avgPrice * $cmr;
            $bepUnits = $cmPerUnit > 0 ? ceil($fixedCosts / $cmPerUnit) : 0;
        } elseif ($bepRupiah > 0) {
            $estimatedPrice = 25000; // Asumsi rata-rata Rp 25.000 per transaksi
            $bepUnits = ceil($bepRupiah / $estimatedPrice);
        }

        // Status pencapaian target
        $targetDifference = $targetSales - $bepRupiah;
        $isTargetProfitable = $targetDifference > 0;
        $estimatedProfitAtTarget = ($targetSales * $cmr) - $fixedCosts;

        // Generate Chart Dataset for Chart.js
        $chartData = $this->generateChartData($fixedCosts, $operationalCosts, $targetSales, $bepRupiah, $cmr);

        return [
            'fixed_costs' => $fixedCosts,
            'operational_costs' => $operationalCosts,
            'target_sales' => $targetSales,
            'target_units' => $targetUnits,
            'profit_margin' => $profitMargin,
            'gross_margin_ratio' => round($grossMarginRatio * 100, 2),
            'op_cost_ratio' => round($opCostRatio * 100, 2),
            'cmr' => round($cmr * 100, 2),
            'bep_rupiah' => $bepRupiah,
            'bep_units' => (int) $bepUnits,
            'target_difference' => $targetDifference,
            'is_target_profitable' => $isTargetProfitable,
            'estimated_profit' => round($estimatedProfitAtTarget, 0),
            'chart' => $chartData,
        ];
    }

    /**
     * Generate coordinate points for Break Even Point Visual Chart
     */
    protected function generateChartData(
        float $fixedCosts,
        float $operationalCosts,
        float $targetSales,
        float $bepRupiah,
        float $cmr
    ): array {
        $maxScale = max($bepRupiah * 1.5, $targetSales * 1.2, $fixedCosts * 2, 10000000);
        $steps = 8;
        $stepSize = $maxScale / $steps;

        $labels = [];
        $fixedCostSeries = [];
        $totalCostSeries = [];
        $totalRevenueSeries = [];

        $vcRatio = 1 - $cmr;

        for ($i = 0; $i <= $steps; $i++) {
            $revenue = round($i * $stepSize, 0);
            $labels[] = 'Rp '.number_format($revenue, 0, ',', '.');
            $fixedCostSeries[] = $fixedCosts;
            $totalCostSeries[] = round($fixedCosts + ($revenue * $vcRatio), 0);
            $totalRevenueSeries[] = $revenue;
        }

        return [
            'labels' => $labels,
            'fixed_costs' => $fixedCostSeries,
            'total_costs' => $totalCostSeries,
            'total_revenues' => $totalRevenueSeries,
            'bep_point' => [
                'x_label' => 'Rp '.number_format($bepRupiah, 0, ',', '.'),
                'y_value' => $bepRupiah,
            ],
        ];
    }
}
