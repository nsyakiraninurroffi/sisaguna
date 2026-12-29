<?php

use App\Http\Controllers\AccountPasswordController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AsistenController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DonationPhotoController;
use App\Http\Controllers\LiveUpdateController;
use App\Http\Controllers\Mitra;
use App\Http\Controllers\Pic;
use Illuminate\Support\Facades\Route;

// Halaman utama publik dan autentikasi untuk pengguna yang belum masuk
Route::middleware('guest')->group(function (): void {
    Route::get('/', [AuthController::class, 'showLanding'])->name('home');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

// Rute terautentikasi berbasis session
Route::middleware(['auth', 'donasi.kedaluwarsa'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Ganti kata sandi akun sendiri (semua peran, termasuk mitra yang belum terverifikasi)
    Route::get('/akun/kata-sandi', [AccountPasswordController::class, 'edit'])->name('account.password.edit');
    Route::put('/akun/kata-sandi', [AccountPasswordController::class, 'update'])
        ->middleware('throttle:sensitive-actions')
        ->name('account.password.update');

    // Token versi ringan untuk pembaruan langsung (dipoll browser tiap beberapa detik)
    Route::get('/langsung', LiveUpdateController::class)
        ->middleware('throttle:live-updates')
        ->name('live.token');

    // Asisten SisaGuna: tanya jawab untuk semua peran
    Route::post('/asisten/tanya', [AsistenController::class, 'tanya'])
        ->middleware('throttle:asisten')
        ->name('asisten.tanya');

    // Penyajian foto donasi dari disk private dengan otorisasi Policy
    Route::get('/donasi/{foodDonation}/foto', DonationPhotoController::class)
        ->name('donations.photo');

    // Dashboard dan fitur administrasi khusus role admin
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/mitra', [Admin\MitraController::class, 'index'])->name('mitra.index');
        Route::post('/mitra/{mitra}/verifikasi', [Admin\MitraController::class, 'verify'])
            ->middleware('throttle:sensitive-actions')
            ->name('mitra.verify');
        Route::post('/mitra/{mitra}/cabut-verifikasi', [Admin\MitraController::class, 'revoke'])
            ->middleware('throttle:sensitive-actions')
            ->name('mitra.revoke');
        Route::post('/asisten/ringkasan', [AsistenController::class, 'ringkasan'])
            ->middleware('throttle:asisten')
            ->name('asisten.ringkasan');
        Route::get('/log', [Admin\LogController::class, 'index'])->name('logs.index');
        Route::get('/laporan/ekspor', [Admin\ReportController::class, 'export'])->name('reports.export');
    });

    Route::get('/pic', [Pic\DashboardController::class, 'index'])
        ->middleware('role:pic')
        ->name('pic.dashboard');

    // Fitur input dan daftar donasi khusus PIC sekolah
    Route::middleware('role:pic')->prefix('pic/donasi')->name('pic.donations.')->group(function (): void {
        Route::get('/', [Pic\DonationController::class, 'index'])->name('index');
        Route::get('/buat', [Pic\DonationController::class, 'create'])->name('create');
        Route::post('/', [Pic\DonationController::class, 'store'])
            ->middleware('throttle:sensitive-actions')
            ->name('store');
        Route::get('/{foodDonation}', [Pic\DonationController::class, 'show'])->name('show');
    });

    Route::get('/mitra', [Mitra\DashboardController::class, 'index'])
        ->middleware('role:mitra')
        ->name('mitra.dashboard');

    Route::get('/mitra/menunggu-verifikasi', [Mitra\DashboardController::class, 'pending'])
        ->middleware('role:mitra')
        ->name('mitra.pending');

    // Fitur matching donasi dan klaim khusus mitra terverifikasi
    Route::middleware(['role:mitra', 'verified.mitra'])->prefix('mitra')->name('mitra.')->group(function (): void {
        Route::get('/donasi', [Mitra\DonationController::class, 'index'])->name('donations.index');
        Route::get('/donasi/data', [Mitra\DonationController::class, 'feed'])
            ->middleware('throttle:mitra-feed')
            ->name('donations.feed');
        Route::post('/donasi/{foodDonation}/klaim', [Mitra\ClaimController::class, 'store'])
            ->middleware('throttle:sensitive-actions')
            ->name('donations.claim');

        Route::get('/klaim', [Mitra\ClaimController::class, 'index'])->name('claims.index');
        Route::post('/klaim/{claim}/selesai', [Mitra\ClaimController::class, 'complete'])
            ->middleware('throttle:sensitive-actions')
            ->name('claims.complete');
        Route::post('/klaim/{claim}/tolak', [Mitra\ClaimController::class, 'reject'])
            ->middleware('throttle:sensitive-actions')
            ->name('claims.reject');
        Route::post('/klaim/{claim}/batal', [Mitra\ClaimController::class, 'cancel'])
            ->middleware('throttle:sensitive-actions')
            ->name('claims.cancel');
    });
});
