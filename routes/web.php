<?php

use App\Http\Controllers\Customer\AuthController;
use App\Http\Controllers\Customer\BookingController;
use App\Http\Controllers\Customer\CatalogController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Public Customer Routes
Route::get('/', [CatalogController::class, 'index'])->name('home');
Route::get('/film/{film}', [CatalogController::class, 'show'])->name('film.show');
Route::get('/demo/denah', [CatalogController::class, 'seatmapDemo'])->name('demo.seatmap');
Route::view('/bantuan', 'customer.help')->name('help');

// Safe uploaded poster serving (stored outside public webroot per ASVS V5 / ADM-04)
Route::get('/media/posters/{filename}', function (string $filename) {
    $safe = basename($filename);
    if (!Storage::disk('local')->exists("posters/{$safe}")) {
        abort(404);
    }
    return response()->file(Storage::disk('local')->path("posters/{$safe}"));
})->where('filename', '[A-Za-z0-9._-]+')->name('posters.show');

// Customer Authentication (PL-03, PL-04, PL-05)
Route::middleware('guest')->group(function () {
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/verifikasi', [AuthController::class, 'showVerify'])->name('verify.show');
    Route::post('/verifikasi', [AuthController::class, 'verify'])->name('verify.submit')->middleware('throttle:10,1');
    Route::post('/verifikasi/kirim-ulang', [AuthController::class, 'resendOtp'])->name('verify.resend')->middleware('throttle:5,1');

    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:15,1');
    Route::get('/lupa-sandi', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/lupa-sandi', [AuthController::class, 'sendReset'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/atur-ulang-sandi', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/atur-ulang-sandi', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Public read-only seatmap API (used by PL-06 and PT-07)
Route::get('/api/showtimes/{showtime}/seatmap', [BookingController::class, 'seatmapJson'])->name('api.seatmap');

// Authenticated Customer Routes (RBAC: CUSTOMER only)
Route::middleware(['auth', 'role:CUSTOMER'])->group(function () {
    Route::get('/jadwal/{showtime}/kursi', [BookingController::class, 'selectSeats'])->name('seats.select');
    Route::post('/api/showtimes/{showtime}/hold', [BookingController::class, 'holdSeats'])
        ->middleware('throttle:20,1')
        ->name('api.seats.hold');
    Route::delete('/api/bookings/{booking}/hold', [BookingController::class, 'releaseHold'])->name('api.seats.release');

    Route::get('/pesan/bayar', [BookingController::class, 'checkout'])->name('checkout.show');
    Route::post('/pesan/bayar', [BookingController::class, 'processPayment'])->name('checkout.pay');
    Route::get('/pesan/hasil/{code}', [BookingController::class, 'result'])->name('checkout.result');

    Route::get('/pesanan', [BookingController::class, 'orders'])->name('orders.index');
    Route::get('/pesanan/{code}', [BookingController::class, 'orderDetail'])->name('orders.show');
    Route::post('/pesanan/{code}/batal-pending', [BookingController::class, 'cancelPending'])->name('orders.cancel-pending');
    Route::get('/pesanan/{code}/batal', [BookingController::class, 'showCancel'])->name('orders.cancel');
    Route::post('/pesanan/{code}/batal', [BookingController::class, 'processCancel'])->name('orders.cancel.submit');

    Route::get('/akun', [AuthController::class, 'account'])->name('account.show');
    Route::put('/akun/profil', [AuthController::class, 'updateProfile'])->name('account.profile');
    Route::put('/akun/sandi', [AuthController::class, 'updatePassword'])->name('account.password');
    Route::post('/akun/nonaktifkan', [AuthController::class, 'deactivateAccount'])->name('account.deactivate');
});
