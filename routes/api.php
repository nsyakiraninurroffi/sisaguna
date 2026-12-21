<?php

use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClaimController;
use App\Http\Controllers\Api\V1\DonationController;
use App\Http\Controllers\DonationPhotoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 SisaGuna (token Bearer, tanpa session)
|--------------------------------------------------------------------------
| Memakai ulang Service, Policy, dan FormRequest yang sama dengan versi web,
| jadi aturan 4 jam BGN, klaim tanpa bentrok, dan log aktivitas tetap berlaku.
*/
Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:api-login')
        ->name('auth.login');

    Route::middleware(['auth.token', 'throttle:api'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');

        // PIC dan mitra terverifikasi
        Route::middleware('role:pic,mitra')->group(function (): void {
            Route::get('/donations', [DonationController::class, 'index'])->name('donations.index');
            Route::get('/donations/{foodDonation}', [DonationController::class, 'show'])->name('donations.show');
            Route::get('/donations/{foodDonation}/photo', DonationPhotoController::class)->name('donations.photo');
        });

        Route::post('/donations', [DonationController::class, 'store'])
            ->middleware(['role:pic', 'throttle:sensitive-actions'])
            ->name('donations.store');

        // Klaim khusus mitra terverifikasi
        Route::middleware(['role:mitra', 'verified.mitra'])->group(function (): void {
            Route::get('/claims', [ClaimController::class, 'index'])->name('claims.index');
            Route::post('/donations/{foodDonation}/claim', [ClaimController::class, 'store'])
                ->middleware('throttle:sensitive-actions')->name('claims.store');
            Route::post('/claims/{claim}/complete', [ClaimController::class, 'complete'])
                ->middleware('throttle:sensitive-actions')->name('claims.complete');
            Route::post('/claims/{claim}/reject', [ClaimController::class, 'reject'])
                ->middleware('throttle:sensitive-actions')->name('claims.reject');
            Route::post('/claims/{claim}/cancel', [ClaimController::class, 'cancel'])
                ->middleware('throttle:sensitive-actions')->name('claims.cancel');
        });

        // Khusus admin
        Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
            Route::get('/impact', [AdminController::class, 'impact'])->name('impact');
            Route::get('/mitra', [AdminController::class, 'mitra'])->name('mitra.index');
            Route::post('/mitra/{mitra}/verify', [AdminController::class, 'verify'])->name('mitra.verify');
            Route::post('/mitra/{mitra}/revoke', [AdminController::class, 'revoke'])->name('mitra.revoke');
            Route::get('/logs', [AdminController::class, 'logs'])->name('logs.index');
        });
    });
});
