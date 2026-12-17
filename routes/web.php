<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IncomingTransactionController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OutgoingRequestController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockManagementController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SystemSettingController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->name('password.update');
});

Route::middleware(['auth', 'role:admin,manajer,petugas_gudang,pengguna'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Tahap 1: Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/chart-data', [DashboardController::class, 'chartData'])->name('dashboard.chart-data');

    Route::get('/dashboard/low-stock-alerts', [DashboardController::class, 'lowStockAlerts'])
        ->middleware('role:admin,manajer,petugas_gudang')
        ->name('dashboard.low-stock');

    Route::get('/dashboard/export-summary', [DashboardController::class, 'exportSummary'])
        ->middleware('role:admin,manajer')
        ->name('dashboard.export');

    // Tahap 2: Master Data Barang & Setup
    Route::get('/items', [ItemController::class, 'index'])->name('items.index');
    Route::get('/items/{item}/stock-card', [ItemController::class, 'stockCard'])->name('items.stock-card');

    Route::middleware('role:admin,manajer,petugas_gudang')->group(function (): void {
        Route::get('/items/create', [ItemController::class, 'create'])->name('items.create');
        Route::post('/items', [ItemController::class, 'store'])->name('items.store');
        Route::get('/items/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
        Route::put('/items/{item}', [ItemController::class, 'update'])->name('items.update');
        Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');

        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::resource('units', UnitController::class)->except(['show']);
        Route::resource('suppliers', SupplierController::class)->except(['show']);
        Route::resource('locations', LocationController::class)->except(['show']);
    });

    Route::middleware('role:admin')->group(function (): void {
        Route::resource('users', UserController::class)->except(['show']);
    });

    // Tahap 3: Transaksi & Stok
    Route::middleware('role:admin,manajer,petugas_gudang')->group(function (): void {
        Route::get('/incoming-transactions', [IncomingTransactionController::class, 'index'])->name('incoming-transactions.index');
        Route::get('/incoming-transactions/create', [IncomingTransactionController::class, 'create'])->name('incoming-transactions.create');
        Route::post('/incoming-transactions', [IncomingTransactionController::class, 'store'])->name('incoming-transactions.store');
    });

    Route::get('/outgoing-requests', [OutgoingRequestController::class, 'index'])->name('outgoing-requests.index');
    Route::get('/outgoing-requests/create', [OutgoingRequestController::class, 'create'])->name('outgoing-requests.create');
    Route::post('/outgoing-requests', [OutgoingRequestController::class, 'store'])->name('outgoing-requests.store');

    Route::post('/outgoing-requests/{outgoingRequest}/approve', [OutgoingRequestController::class, 'approve'])
        ->middleware('role:admin,manajer')
        ->name('outgoing-requests.approve');
    Route::post('/outgoing-requests/{outgoingRequest}/reject', [OutgoingRequestController::class, 'reject'])
        ->middleware('role:admin,manajer')
        ->name('outgoing-requests.reject');
    Route::post('/outgoing-requests/{outgoingRequest}/process', [OutgoingRequestController::class, 'process'])
        ->middleware('role:admin,petugas_gudang')
        ->name('outgoing-requests.process');

    Route::get('/stock-management', [StockManagementController::class, 'index'])->name('stock.index');

    Route::middleware('role:admin,manajer,petugas_gudang')->group(function (): void {
        Route::get('/stock-opnames', [StockOpnameController::class, 'index'])->name('stock-opnames.index');
        Route::get('/stock-opnames/create', [StockOpnameController::class, 'create'])->name('stock-opnames.create');
        Route::post('/stock-opnames', [StockOpnameController::class, 'store'])->name('stock-opnames.store');
    });

    Route::post('/stock-opnames/{stockOpname}/approve', [StockOpnameController::class, 'approve'])
        ->middleware('role:admin,manajer')
        ->name('stock-opnames.approve');
    Route::post('/stock-opnames/{stockOpname}/reject', [StockOpnameController::class, 'reject'])
        ->middleware('role:admin,manajer')
        ->name('stock-opnames.reject');

    // Tahap 4: Laporan, Notifikasi, Pengaturan Sistem & Audit Log
    Route::middleware('role:admin,manajer')->group(function (): void {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export-excel', [ReportController::class, 'exportExcel'])->name('reports.export-excel');
        Route::get('/reports/print', [ReportController::class, 'printView'])->name('reports.print');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::middleware('role:admin')->group(function (): void {
        Route::get('/settings', [SystemSettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SystemSettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/backup', [SystemSettingController::class, 'backupDatabase'])->name('settings.backup');
    });
});
