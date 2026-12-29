<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Menambahkan header keamanan HTTP standar pada setiap respons web untuk mencegah
     * clickjacking, MIME sniffing, kebocoran referrer, serta akses perangkat sensitif.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Nonce dibuat sebelum view dirender agar tag Vite dan skrip/gaya inline membawa nonce yang sama
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Content-Security-Policy', $this->kebijakanKonten($nonce));

        // HSTS hanya bermakna (dan hanya dikirim) lewat HTTPS; di XAMPP lokal berbasis http tidak aktif
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    /**
     * Content-Security-Policy: hanya sumber milik sendiri, skrip dan gaya inline wajib bernonce.
     *
     * `style-src-attr 'unsafe-inline'` hanya untuk atribut style (lebar bar dan variabel CSS);
     * atribut style tidak dapat menjalankan skrip. Saat `npm run dev` (berkas public/hot ada),
     * server Vite lokal ikut diizinkan agar hot reload tetap jalan.
     */
    private function kebijakanKonten(string $nonce): string
    {
        $vite = file_exists(public_path('hot')) ? ' http://localhost:5173 http://127.0.0.1:5173 ws://localhost:5173 ws://127.0.0.1:5173' : '';

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'{$vite}",
            "style-src 'self' 'nonce-{$nonce}'{$vite}",
            "style-src-attr 'unsafe-inline'",
            "img-src 'self' data: blob:",
            "font-src 'self'{$vite}",
            "connect-src 'self'{$vite}",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
