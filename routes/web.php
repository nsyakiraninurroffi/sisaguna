<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MitraDashboardController;
use App\Http\Controllers\PicDashboardController;
use Illuminate\Support\Facades\Route;

// Halaman utama dan autentikasi untuk pengguna yang belum masuk
Route::middleware('guest')->group(function (): void {
    Route::get('/', [AuthController::class, 'showLogin'])->name('home');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

// Rute terautentikasi berbasis session
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard placeholder per role
    Route::get('/admin', [AdminDashboardController::class, 'index'])
        ->middleware('role:admin')
        ->name('admin.dashboard');

    Route::get('/pic', [PicDashboardController::class, 'index'])
        ->middleware('role:pic')
        ->name('pic.dashboard');

    Route::get('/mitra', [MitraDashboardController::class, 'index'])
        ->middleware('role:mitra')
        ->name('mitra.dashboard');

    Route::get('/mitra/menunggu-verifikasi', [MitraDashboardController::class, 'pending'])
        ->middleware('role:mitra')
        ->name('mitra.pending');
});
