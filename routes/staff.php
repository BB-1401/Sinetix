<?php

use App\Http\Controllers\Staff\CashierController;
use App\Http\Controllers\Staff\StaffAuthController;
use App\Http\Controllers\Staff\ValidatorController;
use Illuminate\Support\Facades\Route;

Route::prefix('staff')->name('staff.')->group(function () {
    Route::get('/masuk', [StaffAuthController::class, 'showLogin'])->middleware('guest')->name('login');
    Route::post('/masuk', [StaffAuthController::class, 'login'])->middleware(['guest', 'throttle:10,1'])->name('login.submit');

    Route::middleware(['auth', 'role:STAFF'])->group(function () {
        Route::post('/keluar', [StaffAuthController::class, 'logout'])->name('logout');
        Route::get('/ganti-sandi', [StaffAuthController::class, 'showChangePassword'])->name('password.first');
        Route::post('/ganti-sandi', [StaffAuthController::class, 'changePassword'])->name('password.first.submit');

        // PT-02 Beranda Petugas
        Route::get('/', [CashierController::class, 'home'])->name('home');

        // PT-10 Bantuan Pelanggan & Cetak Ulang
        Route::get('/bantuan', [CashierController::class, 'help'])->name('help');
        Route::post('/bantuan/cetak-ulang/{ticket}', [CashierController::class, 'reprintTicket'])->name('tickets.reprint');
        Route::post('/lapor-masalah', [ValidatorController::class, 'reportIncident'])->name('incident.report');

        // Validator routes (can_validate)
        Route::middleware('staff.can:validate')->group(function () {
            Route::get('/pos', [ValidatorController::class, 'selectPost'])->name('post.select');
            Route::post('/pos', [ValidatorController::class, 'setPost'])->name('post.set');
            Route::get('/validasi', [ValidatorController::class, 'validatePage'])->name('validate.index');
            Route::post('/api/validate', [ValidatorController::class, 'validateTicket'])
                ->middleware('throttle:60,1')
                ->name('api.validate');
        });

        // Cashier routes (can_cashier)
        Route::middleware('staff.can:cashier')->group(function () {
            Route::get('/shift/buka', [CashierController::class, 'showOpenShift'])->name('shift.open');
            Route::post('/shift/buka', [CashierController::class, 'openShift'])->name('shift.open.submit');
            Route::get('/shift/tutup', [CashierController::class, 'showCloseShift'])->name('shift.close');
            Route::post('/shift/tutup', [CashierController::class, 'closeShift'])->name('shift.close.submit');

            Route::get('/loket/bayar', [CashierController::class, 'counterPay'])->name('counter.pay');
            Route::post('/api/counter/{code}/confirm', [CashierController::class, 'confirmCounter'])->name('api.counter.confirm');

            Route::get('/loket/jual', [CashierController::class, 'walkin'])->name('walkin.index');
            Route::post('/api/walkin/hold', [CashierController::class, 'walkinHold'])->name('api.walkin.hold');
            Route::post('/api/walkin', [CashierController::class, 'walkinConfirm'])->name('api.walkin.confirm');

            Route::get('/loket/tiket/{code}', [CashierController::class, 'printTickets'])->name('tickets.print');

            Route::get('/refund', [CashierController::class, 'refunds'])->name('refunds.index');
            Route::post('/refund/ajukan', [CashierController::class, 'createWalkinRefund'])->name('refunds.create');
            Route::post('/api/refunds/{refund}/process', [CashierController::class, 'processRefund'])->name('api.refunds.process');

            Route::get('/riwayat', [CashierController::class, 'history'])->name('history');
        });
    });
});
