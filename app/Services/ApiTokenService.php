<?php

namespace App\Services;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Token akses pribadi untuk API v1. Dibuat sendiri (tanpa paket tambahan) agar proyek tetap
 * ringan dan mudah dipasang juri. Token berformat "{id}|{40 karakter acak}", hanya hash-nya disimpan.
 */
class ApiTokenService
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    /** Masa berlaku token dalam hari. */
    public const MASA_BERLAKU_HARI = 30;

    /**
     * Memeriksa email dan kata sandi dengan batas percobaan yang sama seperti login web,
     * lalu menerbitkan token baru.
     *
     * @return array{token: string, user: User, expires_at: Carbon}
     *
     * @throws ValidationException
     */
    public function masuk(Request $request, string $email, string $password, string $namaPerangkat): array
    {
        $kunci = Str::transliterate(Str::lower($email).'|'.$request->ip().'|api');

        if (RateLimiter::tooManyAttempts($kunci, self::MAX_ATTEMPTS)) {
            event(new Lockout($request));

            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.',
            ]);
        }

        // Validasi saja, tanpa membuat session
        $user = User::query()->where('email', $email)->first();
        $valid = $user !== null && Auth::guard('web')->getProvider()->validateCredentials($user, ['password' => $password]);

        if (! $valid) {
            RateLimiter::hit($kunci, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi yang Anda masukkan salah.',
            ]);
        }

        RateLimiter::clear($kunci);

        return $this->terbitkan($user, $namaPerangkat);
    }

    /**
     * @return array{token: string, user: User, expires_at: Carbon}
     */
    public function terbitkan(User $user, string $nama): array
    {
        $acak = Str::random(40);
        $kedaluwarsa = now()->addDays(self::MASA_BERLAKU_HARI);

        $token = ApiToken::query()->create([
            'user_id' => $user->id,
            'name' => Str::limit($nama, 100, ''),
            'token_hash' => hash('sha256', $acak),
            'expires_at' => $kedaluwarsa,
        ]);

        return [
            'token' => $token->id.'|'.$acak,
            'user' => $user,
            'expires_at' => $kedaluwarsa,
        ];
    }

    /**
     * Mencari token yang masih berlaku dari string "{id}|{acak}". Null jika tidak valid atau sudah lewat masa berlaku.
     */
    public function temukan(string $teks): ?ApiToken
    {
        if (substr_count($teks, '|') !== 1) {
            return null;
        }

        [$id, $acak] = explode('|', $teks, 2);

        if (! ctype_digit($id) || $acak === '') {
            return null;
        }

        $token = ApiToken::query()->with('user')->find((int) $id);

        if ($token === null || ! hash_equals($token->token_hash, hash('sha256', $acak))) {
            return null;
        }

        if ($token->expires_at !== null && $token->expires_at->isPast()) {
            return null;
        }

        return $token;
    }

    /**
     * Mencabut token yang sedang dipakai (logout dari perangkat ini).
     */
    public function cabut(ApiToken $token): void
    {
        $token->delete();
    }
}
