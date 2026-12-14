<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockOpname;
use App\Services\StockOpnameService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockOpnameController extends Controller
{
    protected StockOpnameService $service;

    public function __construct(StockOpnameService $service)
    {
        $this->service = $service;
    }

    /**
     * Display a listing of stock opname sessions.
     */
    public function index(Request $request): View
    {
        $query = StockOpname::with(['user', 'category', 'adjuster'])->latest('opname_date');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('opname_number', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        $opnames = $query->paginate(15)->withQueryString();

        // Metric summaries
        $totalAdjusted = StockOpname::where('status', 'adjusted')->count();
        $totalDraft = StockOpname::where('status', 'draft')->count();
        $thisMonthDiffValue = (float) StockOpname::where('status', 'adjusted')
            ->whereYear('opname_date', Carbon::now()->year)
            ->whereMonth('opname_date', Carbon::now()->month)
            ->sum('total_difference_value');

        return view('stock_opnames.index', compact('opnames', 'totalAdjusted', 'totalDraft', 'thisMonthDiffValue'));
    }

    /**
     * Show the form for creating a new stock opname session.
     */
    public function create(): View
    {
        $categories = Category::orderBy('name', 'asc')->get();
        $products = Product::where('is_active', true)->orderBy('name', 'asc')->get(['id', 'code', 'name', 'current_stock']);
        $previewNumber = StockOpname::generateOpnameNumber();

        return view('stock_opnames.create', compact('categories', 'products', 'previewNumber'));
    }

    /**
     * Store a newly created stock opname session in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'opname_date' => ['required', 'date'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['exists:products,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $opname = $this->service->createSession($validated, auth()->id());

        return redirect()->route('stock-opnames.show', $opname->id)
            ->with('success', "Sesi Stok Opname {$opname->opname_number} berhasil dibuat. Silakan lakukan pencatatan hitungan fisik.");
    }

    /**
     * Display the specified stock opname session & reconciliation sheet.
     */
    public function show(StockOpname $stockOpname, Request $request): View
    {
        $stockOpname->load([
            'user',
            'category',
            'adjuster',
            'items' => function ($q) use ($request) {
                if ($request->input('filter_diff') === 'only_diff') {
                    $q->where('difference_qty', '!=', 0);
                }
                $q->with(['product.unit', 'product.productUnits.unit']);
            },
        ]);

        $totalItemsCount = $stockOpname->items()->count();
        $diffItemsCount = $stockOpname->items()->where('difference_qty', '!=', 0)->count();

        return view('stock_opnames.show', compact('stockOpname', 'totalItemsCount', 'diffItemsCount'));
    }

    /**
     * Update physical counts and difference details for draft opname items.
     */
    public function updateItems(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*.physical_stock' => ['required', 'integer', 'min:0'],
            'items.*.reason' => ['nullable', 'string', 'max:255'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $this->service->updateDraftItems($stockOpname, $validated['items']);

        return back()->with('success', 'Hasil hitung fisik berhasil disimpan sebagai draft.');
    }

    /**
     * Apply stock adjustments: update physical batches and product stocks.
     */
    public function adjust(StockOpname $stockOpname): RedirectResponse
    {
        $this->service->applyAdjustment($stockOpname, auth()->id());

        return redirect()->route('stock-opnames.show', $stockOpname->id)
            ->with('success', 'Penyesuaian stok berhasil diterapkan! Stok seluruh obat di database telah disinkronkan sesuai hasil hitung fisik.');
    }

    /**
     * Cancel / delete a draft stock opname session.
     */
    public function destroy(StockOpname $stockOpname): RedirectResponse
    {
        if ($stockOpname->isDraft()) {
            $stockOpname->delete();

            return redirect()->route('stock-opnames.index')
                ->with('success', "Sesi Stok Opname {$stockOpname->opname_number} berhasil dihapus.");
        }

        return redirect()->route('stock-opnames.index')
            ->with('error', 'Sesi stok opname yang sudah disesuaikan tidak dapat dihapus.');
    }

    /**
     * Print field worksheet checklist (Lembar Kerja Opname Rak Obat).
     */
    public function printWorksheet(StockOpname $stockOpname): View
    {
        $stockOpname->load([
            'user',
            'category',
            'items.product.unit',
            'items.product.category',
            'items.product.productUnits.unit',
        ]);

        return view('stock_opnames.worksheet', compact('stockOpname'));
    }

    /**
     * Print official stocktake reconciliation report (Berita Acara Hasil Stok Opname).
     */
    public function printReport(StockOpname $stockOpname): View
    {
        $stockOpname->load([
            'user',
            'category',
            'adjuster',
            'items' => function ($q) {
                $q->with(['product.unit', 'product.category']);
            },
        ]);

        return view('stock_opnames.report', compact('stockOpname'));
    }
}
