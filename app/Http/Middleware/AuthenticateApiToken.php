<?php

namespace App\Http\Middleware;

use App\Services\ApiTokenService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function __construct(private readonly ApiTokenService $tokenService) {}

    /**
     * Mengautentikasi permintaan API dari header "Authorization: Bearer {id}|{token}".
     * Pengguna dipasang ke guard web untuk satu permintaan ini saja (tanpa session),
     * sehingga Policy, Gate, dan FormRequest yang sudah ada dapat dipakai ulang.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $teks = $request->bearerToken();
        $token = $teks ? $this->tokenService->temukan($teks) : null;

        if ($token === null || $token->user === null) {
            return response()->json(['message' => 'Token tidak valid atau sudah kedaluwarsa.'], 401);
        }

        // Perbarui jejak pemakaian paling sering sekali per menit agar tidak membebani database
        if ($token->last_used_at === null || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        Auth::guard('web')->setUser($token->user);
        $request->setUserResolver(fn () => $token->user);
        $request->attributes->set('api_token', $token);

        return $next($request);
    }
}
