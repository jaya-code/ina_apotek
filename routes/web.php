<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BepController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ConsignmentReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\PbfController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfitLossController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ResetPasswordController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Authentication & Password Reset Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');

    // Forgot & Reset Password Routes
    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Protected Routes (Must be logged in)
Route::middleware('auth')->group(function () {

    // 1. Routes accessible to BOTH Manager and Kasir
    Route::middleware('role:manager,kasir')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Kasir / POS Penjualan
        Route::prefix('sales')->name('sales.')->group(function () {
            Route::get('/', [SaleController::class, 'index'])->name('index');
            Route::get('/create', [SaleController::class, 'create'])->name('create');
            Route::post('/', [SaleController::class, 'store'])->name('store');
            Route::get('/{sale}', [SaleController::class, 'show'])->name('show');
            Route::get('/{sale}/print', [SaleController::class, 'print'])->name('print');
        });

        // Buka Shift & Tutup Shift Kasir (Shift Management)
        Route::prefix('shifts')->name('shifts.')->group(function () {
            Route::get('/', [ShiftController::class, 'index'])->name('index');
            Route::get('/open', [ShiftController::class, 'openForm'])->name('open');
            Route::post('/open', [ShiftController::class, 'openShift'])->name('open.post');
            Route::get('/{shift}', [ShiftController::class, 'show'])->name('show');
            Route::get('/{shift}/close', [ShiftController::class, 'closeForm'])->name('close');
            Route::post('/{shift}/close', [ShiftController::class, 'closeShift'])->name('close.post');
            Route::get('/{shift}/print', [ShiftController::class, 'print'])->name('print');
        });

        // Read-only catalog / search for products
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/export', [ProductController::class, 'export'])->name('products.export');
        Route::get('/products/download-template', [ProductController::class, 'downloadTemplate'])->name('products.download-template');
        Route::get('/products/api/search', [ProductController::class, 'apiSearch'])->name('products.api.search');
        Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');

        // Stok Opname (Stocktake & Penyesuaian Stok)
        Route::prefix('stock-opnames')->name('stock-opnames.')->group(function () {
            Route::get('/', [StockOpnameController::class, 'index'])->name('index');
            Route::get('/create', [StockOpnameController::class, 'create'])->name('create');
            Route::post('/', [StockOpnameController::class, 'store'])->name('store');
            Route::get('/{stockOpname}', [StockOpnameController::class, 'show'])->name('show');
            Route::put('/{stockOpname}/items', [StockOpnameController::class, 'updateItems'])->name('update-items');
            Route::post('/{stockOpname}/adjust', [StockOpnameController::class, 'adjust'])->name('adjust');
            Route::delete('/{stockOpname}', [StockOpnameController::class, 'destroy'])->name('destroy');
            Route::get('/{stockOpname}/print-worksheet', [StockOpnameController::class, 'printWorksheet'])->name('print-worksheet');
            Route::get('/{stockOpname}/print-report', [StockOpnameController::class, 'printReport'])->name('print-report');
        });

        // Faktur Pembelian PBF
        Route::prefix('purchases')->name('purchases.')->group(function () {
            Route::get('/', [PurchaseController::class, 'index'])->name('index');
            Route::get('/create', [PurchaseController::class, 'create'])->name('create');
            Route::post('/', [PurchaseController::class, 'store'])->name('store');
            Route::get('/{purchase}', [PurchaseController::class, 'show'])->name('show');
            Route::get('/{purchase}/edit', [PurchaseController::class, 'edit'])->name('edit');
            Route::put('/{purchase}', [PurchaseController::class, 'update'])->name('update');
            Route::patch('/{purchase}/status', [PurchaseController::class, 'updateStatus'])->name('update-status');
            Route::delete('/{purchase}', [PurchaseController::class, 'destroy'])->name('destroy');
        });

        
    });

    // 2. Routes accessible to MANAGER ONLY
    Route::middleware('role:manager')->group(function () {

        // BEP (Break Even Point) & Grafik Interaktif
        Route::prefix('bep')->name('bep.')->group(function () {
            Route::get('/', [BepController::class, 'index'])->name('index');
            Route::post('/simulations', [BepController::class, 'storeSimulation'])->name('simulations.store');
            Route::delete('/simulations/{simulation}', [BepController::class, 'destroySimulation'])->name('simulations.destroy');
        });

        // Laporan Laba Rugi
        Route::prefix('reports/profit-loss')->name('reports.profit-loss.')->group(function () {
            Route::get('/', [ProfitLossController::class, 'index'])->name('index');
            Route::get('/print', [ProfitLossController::class, 'print'])->name('print');
            Route::get('/export-excel', [ProfitLossController::class, 'exportExcel'])->name('export-excel');
        });

        // Laporan Tagihan Konsinyasi
        Route::prefix('reports/consignment-billing')->name('reports.consignment-billing.')->group(function () {
            Route::get('/', [ConsignmentReportController::class, 'index'])->name('index');
            Route::get('/print', [ConsignmentReportController::class, 'print'])->name('print');
            Route::get('/export-excel', [ConsignmentReportController::class, 'exportExcel'])->name('export-excel');
        });

        // PBF (Pedagang Besar Farmasi / Supplier)
        Route::prefix('pbf')->name('pbf.')->group(function () {
            Route::get('/', [PbfController::class, 'index'])->name('index');
            Route::get('/create', [PbfController::class, 'create'])->name('create');
            Route::post('/', [PbfController::class, 'store'])->name('store');
            Route::get('/{pbf}/edit', [PbfController::class, 'edit'])->name('edit');
            Route::put('/{pbf}', [PbfController::class, 'update'])->name('update');
            Route::delete('/{pbf}', [PbfController::class, 'destroy'])->name('destroy');
            Route::get('/api/search', [PbfController::class, 'apiSearch'])->name('api.search');
        });

        

        // Master Produk Modifications & Margin
        Route::prefix('products')->name('products.')->group(function () {
            Route::get('/create/new', [ProductController::class, 'create'])->name('create');
            Route::post('/', [ProductController::class, 'store'])->name('store');
            Route::post('/import', [ProductController::class, 'import'])->name('import');
            Route::get('/{product}/edit', [ProductController::class, 'edit'])->name('edit');
            Route::put('/{product}', [ProductController::class, 'update'])->name('update');
            Route::patch('/{product}/margin', [ProductController::class, 'updateMargin'])->name('update-margin');
            Route::delete('/{product}', [ProductController::class, 'destroy'])->name('destroy');
        });

        // Kategori & Margin Kategori
        Route::prefix('categories')->name('categories.')->group(function () {
            Route::get('/', [CategoryController::class, 'index'])->name('index');
            Route::post('/', [CategoryController::class, 'store'])->name('store');
            Route::put('/{category}', [CategoryController::class, 'update'])->name('update');
            Route::delete('/{category}', [CategoryController::class, 'destroy'])->name('destroy');
        });

        // Biaya Operasional & Biaya Tetap
        Route::prefix('expenses')->name('expenses.')->group(function () {
            Route::get('/', [ExpenseController::class, 'index'])->name('index');
            Route::post('/', [ExpenseController::class, 'store'])->name('store');
            Route::put('/{expense}', [ExpenseController::class, 'update'])->name('update');
            Route::delete('/{expense}', [ExpenseController::class, 'destroy'])->name('destroy');
        });

        // User Management (Kasir & Manager)
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::get('/create', [UserController::class, 'create'])->name('create');
            Route::post('/', [UserController::class, 'store'])->name('store');
            Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
            Route::put('/{user}', [UserController::class, 'update'])->name('update');
            Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
        });

        // Pengaturan Apotek & Margin Global
        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('/', [SettingController::class, 'index'])->name('index');
            Route::put('/', [SettingController::class, 'update'])->name('update');
        });

        // Riwayat & Buku Mutasi Stok Obat (Stock Movements)
        Route::prefix('stock-movements')->name('stock-movements.')->group(function () {
            Route::get('/', [StockMovementController::class, 'index'])->name('index');
            Route::get('/export', [StockMovementController::class, 'export'])->name('export');
            Route::get('/print', [StockMovementController::class, 'print'])->name('print');
        });
    });
});
