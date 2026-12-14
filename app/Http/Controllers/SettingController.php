<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $pharmacyName = Setting::get('pharmacy_name', 'Apotek Sehat Sentosa');
        $pharmacyLogo = Setting::get('pharmacy_logo', 'img/logo.png');
        $pharmacyAddress = Setting::get('pharmacy_address', 'Jl. Sudirman No. 123, Jakarta');
        $pharmacyPhone = Setting::get('pharmacy_phone', '0812-3456-7890');
        $defaultMargin = (float) Setting::get('default_margin', 20.00);
        $defaultTaxPercent = (float) Setting::get('default_tax_percent', 0.00);
        $sellingPriceRounding = (int) Setting::get('selling_price_rounding', 500);
        $siaNumber = Setting::get('sia_number', 'SIA-12345/DISKES/2026');
        $sipaNumber = Setting::get('sipa_number', 'SIPA-98765/STRA/2026');
        $pharmacistName = Setting::get('pharmacist_name', 'apt. Budi Santoso, S.Farm.');
        $printerName = Setting::get('printer_name', 'POS-58');
        $printerPaperWidth = Setting::get('printer_paper_width', '58mm');

        return view('settings.index', compact(
            'pharmacyName',
            'pharmacyLogo',
            'pharmacyAddress',
            'pharmacyPhone',
            'defaultMargin',
            'defaultTaxPercent',
            'sellingPriceRounding',
            'siaNumber',
            'sipaNumber',
            'pharmacistName',
            'printerName',
            'printerPaperWidth'
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pharmacy_name' => ['required', 'string', 'max:255'],
            'pharmacy_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'remove_logo' => ['sometimes', 'boolean'],
            'pharmacy_address' => ['nullable', 'string'],
            'pharmacy_phone' => ['nullable', 'string', 'max:50'],
            'default_margin' => ['required', 'numeric', 'min:0', 'max:1000'],
            'default_tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'selling_price_rounding' => ['nullable', 'integer', 'in:0,50,100,500,1000'],
            'sia_number' => ['nullable', 'string', 'max:100'],
            'sipa_number' => ['nullable', 'string', 'max:100'],
            'pharmacist_name' => ['nullable', 'string', 'max:255'],
            'printer_name' => ['nullable', 'string', 'max:100'],
            'printer_paper_width' => ['nullable', 'string', 'max:50'],
        ]);

        Setting::set('pharmacy_name', $validated['pharmacy_name'], 'string', 'pharmacy', 'Nama Apotek');

        if ($request->boolean('remove_logo')) {
            $currentLogo = Setting::get('pharmacy_logo');
            if ($currentLogo && str_starts_with($currentLogo, 'storage/')) {
                $storagePath = str_replace('storage/', '', $currentLogo);
                Storage::disk('public')->delete($storagePath);
            }
            Setting::set('pharmacy_logo', 'img/logo.png', 'string', 'pharmacy', 'Logo Apotek');
        } elseif ($request->hasFile('pharmacy_logo')) {
            $currentLogo = Setting::get('pharmacy_logo');
            if ($currentLogo && str_starts_with($currentLogo, 'storage/')) {
                $storagePath = str_replace('storage/', '', $currentLogo);
                Storage::disk('public')->delete($storagePath);
            }

            $path = $request->file('pharmacy_logo')->store('logos', 'public');
            Setting::set('pharmacy_logo', 'storage/'.$path, 'string', 'pharmacy', 'Logo Apotek');
        }

        Setting::set('pharmacy_address', $validated['pharmacy_address'] ?? '', 'string', 'pharmacy', 'Alamat Apotek');
        Setting::set('pharmacy_phone', $validated['pharmacy_phone'] ?? '', 'string', 'pharmacy', 'Nomor Telepon Apotek');
        Setting::set('default_margin', (float) $validated['default_margin'], 'number', 'margin', 'Margin Keuntungan Default Apotek (%)');
        Setting::set('default_tax_percent', (float) ($validated['default_tax_percent'] ?? 0), 'number', 'finance', 'Default Pajak PPN (%)');

        $rounding = $validated['selling_price_rounding'] ?? Setting::get('selling_price_rounding', 500);
        Setting::set('selling_price_rounding', (int) $rounding, 'number', 'finance', 'Aturan Pembulatan Harga Jual Otomatis (Rp)');
        Setting::set('sia_number', $validated['sia_number'] ?? '', 'string', 'pharmacy', 'Nomor Surat Izin Apotek (SIA)');
        Setting::set('sipa_number', $validated['sipa_number'] ?? '', 'string', 'pharmacy', 'Nomor SIPA Apoteker');
        Setting::set('pharmacist_name', $validated['pharmacist_name'] ?? '', 'string', 'pharmacy', 'Nama Apoteker Pengelola Apotek (APA)');
        Setting::set('printer_name', $validated['printer_name'] ?? 'POS-58', 'string', 'hardware', 'Nama Printer Kasir Struk Termal');
        Setting::set('printer_paper_width', $validated['printer_paper_width'] ?? '58mm', 'string', 'hardware', 'Ukuran Kertas Printer Termal (58mm / 80mm)');

        return redirect()->route('settings.index')->with('success', 'Pengaturan sistem apotek dan logo berhasil diperbarui.');
    }
}
