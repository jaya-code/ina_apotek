<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Pbf;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\Unit;
use App\Services\PurchaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function __construct(
        protected PurchaseService $purchaseService
    ) {}

    public function index(Request $request): View
    {
        $query = Purchase::with(['pbf', 'items']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('pbf', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('pbf_id')) {
            $query->where('pbf_id', $request->input('pbf_id'));
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->input('payment_status'));
        }

        if ($request->filled('type')) {
            if ($request->input('type') === 'consignment') {
                $query->where('is_consignment', true);
            } elseif ($request->input('type') === 'regular') {
                $query->where('is_consignment', false);
            }
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('invoice_date', [$request->input('start_date'), $request->input('end_date')]);
        }

        $purchases = $query->orderBy('invoice_date', 'desc')->paginate(15)->withQueryString();
        $pbfs = Pbf::where('is_active', true)->orderBy('name', 'asc')->get();

        return view('purchases.index', compact('purchases', 'pbfs'));
    }

    public function create(): View
    {
        $pbfs = Pbf::where('is_active', true)->orderBy('name', 'asc')->get();
        $products = Product::where('is_active', true)->with(['category', 'unit', 'productUnits.unit'])->orderBy('name', 'asc')->get();
        $units = Unit::orderBy('name', 'asc')->get();
        $categories = Category::orderBy('name', 'asc')->get();
        $defaultMargin = (float) Setting::get('default_margin', 20.00);
        $defaultTaxPercent = (float) Setting::get('default_tax_percent', 0.00);
        $sellingPriceRounding = (int) Setting::get('selling_price_rounding', 500);

        return view('purchases.create', compact('pbfs', 'products', 'units', 'categories', 'defaultMargin', 'defaultTaxPercent', 'sellingPriceRounding'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'invoice_number' => ['required', 'string', 'max:100', 'unique:purchases,invoice_number'],
            'invoice_date' => ['required', 'date'],
            'pbf_id' => ['required', 'exists:pbfs,id'],
            'is_consignment' => ['sometimes', 'boolean'],
            'due_date' => ['required', 'date'],
            'payment_status' => ['required', 'in:unpaid,paid'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.unit_id' => ['nullable', 'exists:units,id'],
            'items.*.conversion_factor' => ['nullable', 'integer', 'min:1'],
            'items.*.batch_no' => ['required', 'string', 'max:100'],
            'items.*.expired_date' => ['required', 'date'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.purchase_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.margin_percent' => ['required', 'numeric', 'min:0', 'max:1000'],
            'items.*.selling_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $purchase = $this->purchaseService->createPurchase($validated, $validated['items']);

        return redirect()->route('purchases.show', $purchase->id)
            ->with('success', "Faktur Pembelian {$purchase->invoice_number} berhasil disimpan dan stok produk telah diperbarui.");
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load(['pbf', 'items.product.category', 'items.unit', 'items.productBatch.saleItems']);

        return view('purchases.show', compact('purchase'));
    }

    public function edit(Purchase $purchase): View|RedirectResponse
    {
        if (! $purchase->canBeEdited()) {
            return redirect()->route('purchases.show', $purchase->id)
                ->with('error', 'Faktur pembelian hanya dapat diubah pada hari yang sama saat faktur ditambahkan ('.($purchase->created_at ? $purchase->created_at->format('d/m/Y') : '-').').');
        }

        $purchase->load(['pbf', 'items.product.category', 'items.product.unit', 'items.product.productUnits.unit', 'items.unit']);

        $pbfs = Pbf::where('is_active', true)->orWhere('id', $purchase->pbf_id)->orderBy('name', 'asc')->get();
        $products = Product::where('is_active', true)->with(['category', 'unit', 'productUnits.unit'])->orderBy('name', 'asc')->get();
        $units = Unit::orderBy('name', 'asc')->get();
        $categories = Category::orderBy('name', 'asc')->get();
        $defaultMargin = (float) Setting::get('default_margin', 20.00);
        $defaultTaxPercent = (float) Setting::get('default_tax_percent', 0.00);
        $sellingPriceRounding = (int) Setting::get('selling_price_rounding', 500);

        return view('purchases.edit', compact('purchase', 'pbfs', 'products', 'units', 'categories', 'defaultMargin', 'defaultTaxPercent', 'sellingPriceRounding'));
    }

    public function update(Request $request, Purchase $purchase): RedirectResponse
    {
        if (! $purchase->canBeEdited()) {
            return redirect()->route('purchases.show', $purchase->id)
                ->with('error', 'Faktur pembelian hanya dapat diubah pada hari yang sama saat faktur ditambahkan ('.($purchase->created_at ? $purchase->created_at->format('d/m/Y') : '-').').');
        }

        $validated = $request->validate([
            'invoice_number' => ['required', 'string', 'max:100', 'unique:purchases,invoice_number,'.$purchase->id],
            'invoice_date' => ['required', 'date'],
            'pbf_id' => ['required', 'exists:pbfs,id'],
            'is_consignment' => ['sometimes', 'boolean'],
            'due_date' => ['required', 'date'],
            'payment_status' => ['required', 'in:unpaid,paid'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.unit_id' => ['nullable', 'exists:units,id'],
            'items.*.conversion_factor' => ['nullable', 'integer', 'min:1'],
            'items.*.batch_no' => ['required', 'string', 'max:100'],
            'items.*.expired_date' => ['required', 'date'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.purchase_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.margin_percent' => ['required', 'numeric', 'min:0', 'max:1000'],
            'items.*.selling_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->purchaseService->updatePurchase($purchase, $validated, $validated['items']);

        return redirect()->route('purchases.show', $purchase->id)
            ->with('success', "Faktur Pembelian {$purchase->invoice_number} berhasil diperbarui dan stok produk telah disinkronkan.");
    }

    public function updateStatus(Request $request, Purchase $purchase): RedirectResponse
    {
        $validated = $request->validate([
            'payment_status' => ['required', 'in:unpaid,paid'],
        ]);

        $purchase->update($validated);

        return back()->with('success', 'Status pembayaran faktur berhasil diperbarui.');
    }

    public function destroy(Purchase $purchase): RedirectResponse
    {
        $this->purchaseService->deletePurchase($purchase);

        return redirect()->route('purchases.index')->with('success', 'Faktur pembelian berhasil dihapus.');
    }
}
