<?php

use App\Http\Controllers\AccountPasswordController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminLogController;
use App\Http\Controllers\AdminMitraController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AsistenController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DonationPhotoController;
use App\Http\Controllers\LiveUpdateController;
use App\Http\Controllers\MitraClaimController;
use App\Http\Controllers\MitraDashboardController;
use App\Http\Controllers\MitraDonationController;
use App\Http\Controllers\PicDashboardController;
use App\Http\Controllers\PicDonationController;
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
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/mitra', [AdminMitraController::class, 'index'])->name('mitra.index');
        Route::post('/mitra/{mitra}/verifikasi', [AdminMitraController::class, 'verify'])
            ->middleware('throttle:sensitive-actions')
            ->name('mitra.verify');
        Route::post('/mitra/{mitra}/cabut-verifikasi', [AdminMitraController::class, 'revoke'])
            ->middleware('throttle:sensitive-actions')
            ->name('mitra.revoke');
        Route::post('/asisten/ringkasan', [AsistenController::class, 'ringkasan'])
            ->middleware('throttle:asisten')
            ->name('asisten.ringkasan');
        Route::get('/log', [AdminLogController::class, 'index'])->name('logs.index');
        Route::get('/laporan/ekspor', [AdminReportController::class, 'export'])->name('reports.export');
    });

    Route::get('/pic', [PicDashboardController::class, 'index'])
        ->middleware('role:pic')
        ->name('pic.dashboard');

    // Fitur input dan daftar donasi khusus PIC sekolah
    Route::middleware('role:pic')->prefix('pic/donasi')->name('pic.donations.')->group(function (): void {
        Route::get('/', [PicDonationController::class, 'index'])->name('index');
        Route::get('/buat', [PicDonationController::class, 'create'])->name('create');
        Route::post('/', [PicDonationController::class, 'store'])
            ->middleware('throttle:sensitive-actions')
            ->name('store');
        Route::get('/{foodDonation}', [PicDonationController::class, 'show'])->name('show');
    });

    Route::get('/mitra', [MitraDashboardController::class, 'index'])
        ->middleware('role:mitra')
        ->name('mitra.dashboard');

    Route::get('/mitra/menunggu-verifikasi', [MitraDashboardController::class, 'pending'])
        ->middleware('role:mitra')
        ->name('mitra.pending');

    // Fitur matching donasi dan klaim khusus mitra terverifikasi
    Route::middleware(['role:mitra', 'verified.mitra'])->prefix('mitra')->name('mitra.')->group(function (): void {
        Route::get('/donasi', [MitraDonationController::class, 'index'])->name('donations.index');
        Route::get('/donasi/data', [MitraDonationController::class, 'feed'])
            ->middleware('throttle:mitra-feed')
            ->name('donations.feed');
        Route::post('/donasi/{foodDonation}/klaim', [MitraClaimController::class, 'store'])
            ->middleware('throttle:sensitive-actions')
            ->name('donations.claim');

        Route::get('/klaim', [MitraClaimController::class, 'index'])->name('claims.index');
        Route::post('/klaim/{claim}/selesai', [MitraClaimController::class, 'complete'])
            ->middleware('throttle:sensitive-actions')
            ->name('claims.complete');
        Route::post('/klaim/{claim}/tolak', [MitraClaimController::class, 'reject'])
            ->middleware('throttle:sensitive-actions')
            ->name('claims.reject');
        Route::post('/klaim/{claim}/batal', [MitraClaimController::class, 'cancel'])
            ->middleware('throttle:sensitive-actions')
            ->name('claims.cancel');
    });
});
