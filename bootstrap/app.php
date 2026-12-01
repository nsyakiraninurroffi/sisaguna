<?php

use App\Http\Middleware\CheckIdleSessionTimeout;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureVerifiedMitra;
use App\Http\Middleware\SecurityHeaders;
use App\Services\AuthService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Tambahkan proteksi header keamanan dan batas waktu idle sesi ke seluruh rute web
        $middleware->web(append: [
            CheckIdleSessionTimeout::class,
            SecurityHeaders::class,
        ]);

        // Daftarkan alias middleware pemeriksaan role dan verifikasi mitra
        $middleware->alias([
            'role' => EnsureRole::class,
            'verified.mitra' => EnsureVerifiedMitra::class,
        ]);

        // Arahkan pengguna yang sudah login sesuai rolenya saat mengakses halaman tamu
        $middleware->redirectUsersTo(function (Request $request): string {
            $user = $request->user();

            if ($user === null) {
                return route('login');
            }

            return app(AuthService::class)->redirectUrlFor($user);
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
