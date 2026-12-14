<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(Request $request): View
    {
        $query = Shift::with(['user', 'sales']);

        // If cashier, only show own shifts; if manager, can see all or filter by cashier
        if (auth()->user()->isKasir()) {
            $query->where('user_id', auth()->id());
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('start_time', [
                Carbon::parse($request->input('start_date'))->startOfDay(),
                Carbon::parse($request->input('end_date'))->endOfDay(),
            ]);
        }

        $shifts = $query->orderBy('start_time', 'desc')->paginate(15)->withQueryString();
        $cashiers = User::where('is_active', true)->orderBy('name', 'asc')->get();
        $activeShift = auth()->user()->activeShift();

        return view('shifts.index', compact('shifts', 'cashiers', 'activeShift'));
    }

    public function openForm(): View|RedirectResponse
    {
        $activeShift = auth()->user()->activeShift();
        if ($activeShift) {
            return redirect()->route('sales.create')
                ->with('info', "Anda sudah memiliki Shift Aktif (#{$activeShift->id}) yang sedang berjalan.");
        }

        return view('shifts.open');
    }

    public function openShift(Request $request): RedirectResponse
    {
        $activeShift = auth()->user()->activeShift();
        if ($activeShift) {
            return redirect()->route('sales.create')
                ->with('info', "Anda sudah memiliki Shift Aktif (#{$activeShift->id}) yang sedang berjalan.");
        }

        if ($request->has('starting_cash')) {
            $raw = (string) $request->input('starting_cash');
            $clean = str_replace('.', '', $raw);
            $clean = str_replace(',', '.', $clean);
            $request->merge(['starting_cash' => $clean]);
        }

        $validated = $request->validate([
            'starting_cash' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $startingCash = (float) $validated['starting_cash'];

        $shift = Shift::create([
            'user_id' => auth()->id(),
            'start_time' => Carbon::now(),
            'starting_cash' => $startingCash,
            'cash_sales' => 0,
            'non_cash_sales' => 0,
            'total_sales' => 0,
            'expected_cash' => $startingCash,
            'transactions_count' => 0,
            'status' => 'open',
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('sales.create')
            ->with('success', "Shift Kasir #{$shift->id} berhasil dibuka dengan modal awal Rp ".number_format($startingCash, 0, ',', '.').'. Selamat bertugas!');
    }

    public function show(Shift $shift): View
    {
        // Check authorization
        if (auth()->user()->isKasir() && $shift->user_id !== auth()->id()) {
            abort(403, 'Anda tidak diizinkan melihat rekap shift kasir lain.');
        }

        $shift->recalculateTotals();
        $shift->load([
            'user',
            'sales' => function ($q) {
                $q->orderBy('transaction_date', 'desc');
            },
        ]);

        return view('shifts.show', compact('shift'));
    }

    public function closeForm(Shift $shift): View|RedirectResponse
    {
        if ($shift->status === 'closed') {
            return redirect()->route('shifts.show', $shift->id)
                ->with('info', 'Shift ini sudah ditutup sebelumnya.');
        }

        if (auth()->user()->isKasir() && $shift->user_id !== auth()->id()) {
            abort(403, 'Anda tidak diizinkan menutup shift kasir lain.');
        }

        $shift->recalculateTotals();

        return view('shifts.close', compact('shift'));
    }

    public function closeShift(Request $request, Shift $shift): RedirectResponse
    {
        if ($shift->status === 'closed') {
            return redirect()->route('shifts.show', $shift->id)
                ->with('info', 'Shift ini sudah ditutup.');
        }

        if (auth()->user()->isKasir() && $shift->user_id !== auth()->id()) {
            abort(403, 'Anda tidak diizinkan menutup shift kasir lain.');
        }

        if ($request->has('actual_cash')) {
            $raw = (string) $request->input('actual_cash');
            $clean = str_replace('.', '', $raw);
            $clean = str_replace(',', '.', $clean);
            $request->merge(['actual_cash' => $clean]);
        }

        $validated = $request->validate([
            'actual_cash' => ['required', 'numeric', 'min:0'],
            'closing_notes' => ['nullable', 'string'],
        ]);

        $shift->recalculateTotals();

        $actualCash = (float) $validated['actual_cash'];
        $difference = $actualCash - (float) $shift->expected_cash;

        $shift->update([
            'end_time' => Carbon::now(),
            'actual_cash' => $actualCash,
            'cash_difference' => $difference,
            'closing_notes' => $validated['closing_notes'] ?? null,
            'status' => 'closed',
        ]);

        return redirect()->route('shifts.show', $shift->id)
            ->with('success', "Shift Kasir #{$shift->id} berhasil ditutup. Laporan rekapitulasi kasir telah diterbitkan.");
    }

    public function print(Shift $shift): View
    {
        if (auth()->user()->isKasir() && $shift->user_id !== auth()->id()) {
            abort(403);
        }

        $shift->recalculateTotals();
        $shift->load(['user', 'sales']);

        return view('shifts.print', compact('shift'));
    }
}
