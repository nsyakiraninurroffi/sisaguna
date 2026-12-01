<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVerifiedMitra
{
    /**
     * Memastikan pengguna adalah mitra yang sudah diverifikasi admin sebelum mengakses fitur klaim.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Mitra belum terverifikasi (is_verified = false) ditolak aksesnya ke fitur klaim
        if (! $user || $user->role !== 'mitra' || ! $user->is_verified) {
            abort(403, 'Akun mitra Anda menunggu verifikasi admin untuk mengakses fitur ini.');
        }

        return $next($request);
    }
}
