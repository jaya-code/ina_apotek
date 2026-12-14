<?php

namespace App\Http\Controllers;

use App\Models\BepSimulation;
use App\Models\Expense;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\BepCalculatorService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BepController extends Controller
{
    public function __construct(
        protected BepCalculatorService $bepCalculatorService
    ) {}

    public function index(Request $request): View
    {
        // 1. Ambil data aktual bulan ini sebagai default nilai
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        $defaultFixedCost = (float) Expense::where('type', 'fixed')
            ->whereBetween('expense_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->sum('amount');

        $defaultOperationalCost = (float) Expense::where('type', 'operational')
            ->whereBetween('expense_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->sum('amount');

        $actualSalesMonth = (float) Sale::whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->sum('total_amount');

        $systemDefaultMargin = (float) Setting::get('default_margin', 20.00);

        // Fallbacks if fresh database
        if ($defaultFixedCost <= 0) {
            $defaultFixedCost = 15000000; // Contoh 15 jt (sewa, gaji, lisensi)
        }
        if ($defaultOperationalCost <= 0) {
            $defaultOperationalCost = 5000000; // Contoh 5 jt
        }
        $targetSales = $request->filled('target_sales') ? (float) $request->input('target_sales') : ($actualSalesMonth > 0 ? $actualSalesMonth : 50000000);
        $fixedCosts = $request->filled('fixed_costs') ? (float) $request->input('fixed_costs') : $defaultFixedCost;
        $operationalCosts = $request->filled('operational_costs') ? (float) $request->input('operational_costs') : $defaultOperationalCost;
        $profitMargin = $request->filled('profit_margin') ? (float) $request->input('profit_margin') : $systemDefaultMargin;
        $targetUnits = $request->filled('target_units') ? (float) $request->input('target_units') : 2000;

        // Perform calculation
        $result = $this->bepCalculatorService->calculate([
            'fixed_costs' => $fixedCosts,
            'operational_costs' => $operationalCosts,
            'target_sales' => $targetSales,
            'target_units' => $targetUnits,
            'profit_margin' => $profitMargin,
        ]);

        $simulations = BepSimulation::orderBy('created_at', 'desc')->take(10)->get();

        return view('bep.index', compact('result', 'simulations', 'fixedCosts', 'operationalCosts', 'targetSales', 'targetUnits', 'profitMargin'));
    }

    public function storeSimulation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'fixed_costs' => ['required', 'numeric', 'min:0'],
            'operational_costs' => ['required', 'numeric', 'min:0'],
            'target_sales' => ['required', 'numeric', 'min:0'],
            'target_units' => ['nullable', 'numeric', 'min:0'],
            'profit_margin' => ['required', 'numeric', 'min:0', 'max:1000'],
            'notes' => ['nullable', 'string'],
        ]);

        $calc = $this->bepCalculatorService->calculate($validated);

        BepSimulation::create([
            'title' => $validated['title'],
            'simulation_date' => Carbon::now(),
            'fixed_costs' => $validated['fixed_costs'],
            'operational_costs' => $validated['operational_costs'],
            'target_sales' => $validated['target_sales'],
            'target_units' => $validated['target_units'] ?? null,
            'profit_margin' => $validated['profit_margin'],
            'bep_rupiah' => $calc['bep_rupiah'],
            'bep_units' => $calc['bep_units'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('bep.index')->with('success', 'Simulasi BEP berhasil disimpan ke riwayat.');
    }

    public function destroySimulation(BepSimulation $simulation): RedirectResponse
    {
        $simulation->delete();

        return redirect()->route('bep.index')->with('success', 'Simulasi BEP berhasil dihapus.');
    }
}
