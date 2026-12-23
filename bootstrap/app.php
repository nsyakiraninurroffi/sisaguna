<?php

use App\Http\Middleware\AuthenticateApiToken;
use App\Http\Middleware\CheckIdleSessionTimeout;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureVerifiedMitra;
use App\Http\Middleware\ProcessExpiredDonations;
use App\Http\Middleware\SecurityHeaders;
use App\Services\AuthService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Header keamanan dipasang global (paling luar) agar semua respons membawanya,
        // termasuk 404 untuk rute yang tidak ada, 401, dan 419 yang tidak melewati grup web/api
        $middleware->append(SecurityHeaders::class);

        // Batas waktu idle sesi hanya relevan untuk rute web berbasis session
        $middleware->web(append: [
            CheckIdleSessionTimeout::class,
        ]);

        // Autentikasi token harus jalan sebelum route model binding agar tamu mendapat 401, bukan 404
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: AuthenticateApiToken::class
        );
        // Header keamanan dipasang paling luar supaya respons 401 juga membawanya
        $middleware->prependToPriorityList(
            before: AuthenticateApiToken::class,
            prepend: SecurityHeaders::class
        );

        // Daftarkan alias middleware pemeriksaan role dan verifikasi mitra
        $middleware->alias([
            'role' => EnsureRole::class,
            'verified.mitra' => EnsureVerifiedMitra::class,
            'auth.token' => AuthenticateApiToken::class,
            'donasi.kedaluwarsa' => ProcessExpiredDonations::class,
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
        // Seluruh galat di bawah /api dikembalikan sebagai JSON, bukan halaman HTML atau redirect
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => $request->is('api/*') || $request->expectsJson());
    })->create();
