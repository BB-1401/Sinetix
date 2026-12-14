<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\ConfigController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\OperationsController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/masuk', [AdminAuthController::class, 'showLogin'])->middleware('guest')->name('login');
    Route::post('/masuk', [AdminAuthController::class, 'login'])->middleware(['guest', 'throttle:10,1'])->name('login.submit');

    Route::middleware(['auth', 'role:ADMIN'])->group(function () {
        Route::post('/keluar', [AdminAuthController::class, 'logout'])->name('logout');

        // AD-02 Dashboard
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // AD-03, AD-04 Films
        Route::get('/film', [MasterDataController::class, 'films'])->name('films.index');
        Route::get('/film/baru', [MasterDataController::class, 'createFilm'])->name('films.create');
        Route::post('/film', [MasterDataController::class, 'storeFilm'])->name('films.store');
        Route::get('/film/{film}', [MasterDataController::class, 'editFilm'])->name('films.edit');
        Route::put('/film/{film}', [MasterDataController::class, 'updateFilm'])->name('films.update');
        Route::post('/film/{film}/arsip', [MasterDataController::class, 'archiveFilm'])->name('films.archive');

        // AD-05, AD-06 Studios & Seat Layout Editor
        Route::get('/studio', [MasterDataController::class, 'studios'])->name('studios.index');
        Route::post('/studio', [MasterDataController::class, 'storeStudio'])->name('studios.store');
        Route::get('/studio/{studio}/denah', [MasterDataController::class, 'editLayout'])->name('studios.layout');
        Route::get('/api/studios/{studio}/layout', [MasterDataController::class, 'getLayoutJson'])->name('api.studios.layout.get');
        Route::put('/api/studios/{studio}/layout', [MasterDataController::class, 'updateLayoutJson'])->name('api.studios.layout.put');
        Route::post('/api/studios/{studio}/type', [MasterDataController::class, 'changeStudioType'])->name('api.studios.type');

        // AD-07, AD-07A, AD-08 Showtimes & Real-Time Seatmap
        Route::get('/jadwal', [MasterDataController::class, 'showtimes'])->name('showtimes.index');
        Route::get('/jadwal/baru', [MasterDataController::class, 'createShowtime'])->name('showtimes.create');
        Route::post('/jadwal', [MasterDataController::class, 'storeShowtime'])->name('showtimes.store');
        Route::get('/jadwal/{showtime}/denah', [MasterDataController::class, 'showtimeSeatmap'])->name('showtimes.seatmap');
        Route::get('/api/showtimes/{showtime}/seatmap', [MasterDataController::class, 'showtimeSeatmapJson'])->name('api.showtimes.seatmap');

        // AD-09, AD-10, AD-10A Pricing, Settings, Service Fee
        Route::get('/tarif', [ConfigController::class, 'pricing'])->name('pricing.index');
        Route::put('/tarif', [ConfigController::class, 'updatePricing'])->name('pricing.update');
        Route::post('/tarif/libur', [ConfigController::class, 'storeHoliday'])->name('holidays.store');
        Route::delete('/tarif/libur/{holiday}', [ConfigController::class, 'destroyHoliday'])->name('holidays.destroy');

        Route::get('/parameter', [ConfigController::class, 'settings'])->name('settings.index');
        Route::put('/parameter', [ConfigController::class, 'updateSettings'])->name('settings.update');
        Route::get('/parameter/biaya-layanan', [ConfigController::class, 'serviceFee'])->name('settings.service-fee');
        Route::put('/parameter/biaya-layanan', [ConfigController::class, 'updateServiceFee'])->name('settings.service-fee.update');

        // AD-11 Showtime Cancellation by Cinema
        Route::get('/pembatalan-jadwal', [ConfigController::class, 'cancellations'])->name('cancellations.index');
        Route::post('/pembatalan-jadwal/{showtime}', [ConfigController::class, 'executeCancellation'])->name('cancellations.execute');

        // AD-12, AD-13 Transactions & Controlled Override
        Route::get('/transaksi', [OperationsController::class, 'transactions'])->name('transactions.index');
        Route::get('/transaksi/{code}', [OperationsController::class, 'transactionDetail'])->name('transactions.show');
        Route::post('/transaksi/{code}/override', [OperationsController::class, 'overrideTransaction'])->name('transactions.override');

        // AD-14 Customers
        Route::get('/pelanggan', [OperationsController::class, 'customers'])->name('customers.index');
        Route::post('/pelanggan/{user}/reveal', [OperationsController::class, 'revealCustomer'])->name('customers.reveal');
        Route::post('/pelanggan/{user}/toggle', [OperationsController::class, 'toggleCustomer'])->name('customers.toggle');

        // AD-15 Staff Accounts
        Route::get('/staf', [OperationsController::class, 'staff'])->name('staff.index');
        Route::post('/staf', [OperationsController::class, 'storeStaff'])->name('staff.store');
        Route::put('/staf/{user}', [OperationsController::class, 'updateStaff'])->name('staff.update');
        Route::post('/staf/{user}/toggle', [OperationsController::class, 'toggleStaff'])->name('staff.toggle');

        // AD-16 Reports & Export
        Route::get('/laporan', [OperationsController::class, 'reports'])->name('reports.index');
        Route::get('/laporan/ekspor', [OperationsController::class, 'exportReport'])->name('reports.export');

        // AD-17 Shift Verification
        Route::get('/shift', [OperationsController::class, 'shifts'])->name('shifts.index');
        Route::post('/shift/{shift}/verifikasi', [OperationsController::class, 'verifyShift'])->name('shifts.verify');

        // AD-18 Audit Log (Read-only)
        Route::get('/audit', [OperationsController::class, 'auditLogs'])->name('audit.index');
    });
});
