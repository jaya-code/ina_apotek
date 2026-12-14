<?php

namespace App\Http\Controllers;

use App\Models\Pbf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PbfController extends Controller
{
    public function index(Request $request): View
    {
        $query = Pbf::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('pic', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        $pbfs = $query->withCount('purchases')
            ->orderBy('name', 'asc')
            ->paginate(15)
            ->withQueryString();

        return view('pbf.index', compact('pbfs'));
    }

    public function create(): View
    {
        // Auto-generate PBF Code e.g. PBF-001
        $latest = Pbf::latest('id')->first();
        $nextId = $latest ? $latest->id + 1 : 1;
        $defaultCode = 'PBF-'.str_pad((string) $nextId, 3, '0', STR_PAD_LEFT);

        return view('pbf.create', compact('defaultCode'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:pbfs,code'],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'pic' => ['nullable', 'string', 'max:100'],
            'npwp' => ['nullable', 'string', 'max:50'],
            'payment_term_days' => ['required', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        Pbf::create($validated);

        return redirect()->route('pbf.index')->with('success', 'Data PBF berhasil ditambahkan.');
    }

    public function edit(Pbf $pbf): View
    {
        return view('pbf.edit', compact('pbf'));
    }

    public function update(Request $request, Pbf $pbf): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:pbfs,code,'.$pbf->id],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'pic' => ['nullable', 'string', 'max:100'],
            'npwp' => ['nullable', 'string', 'max:50'],
            'payment_term_days' => ['required', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $pbf->update($validated);

        return redirect()->route('pbf.index')->with('success', 'Data PBF berhasil diperbarui.');
    }

    public function destroy(Pbf $pbf): RedirectResponse
    {
        if ($pbf->purchases()->count() > 0) {
            return redirect()->route('pbf.index')->with('error', 'PBF tidak dapat dihapus karena memiliki riwayat faktur pembelian.');
        }

        $pbf->delete();

        return redirect()->route('pbf.index')->with('success', 'Data PBF berhasil dihapus.');
    }

    public function apiSearch(Request $request): JsonResponse
    {
        $term = $request->query('q', '');
        $pbfs = Pbf::where('is_active', true)
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%");
            })
            ->select('id', 'code', 'name', 'payment_term_days')
            ->limit(20)
            ->get();

        return response()->json($pbfs);
    }
}
