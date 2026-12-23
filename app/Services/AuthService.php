<?php

namespace App\Services;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\ActivityLog;
use App\Models\ApiToken;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Batas maksimal percobaan login gagal per menit per kombinasi email dan IP.
     */
    private const MAX_ATTEMPTS = 5;

    /**
     * Durasi penguncian rate limit dalam detik (1 menit).
     */
    private const DECAY_SECONDS = 60;

    /**
     * Memproses login berbasis session dengan proteksi rate limit.
     *
     * @throws ValidationException
     */
    public function login(LoginRequest $request): User
    {
        $credentials = $request->validated();
        $throttleKey = $this->throttleKey($credentials['email'], (string) $request->ip());

        // Tolak login jika sudah mencapai batas 5 percobaan gagal per menit per email + IP
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            event(new Lockout($request));

            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        // Tanpa opsi "ingat saya": cookie remember akan melewati batas idle session 30 menit
        $authenticated = Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ]);

        if (! $authenticated) {
            // Catat percobaan gagal agar rate limiter bertambah untuk kombinasi email + IP
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi yang Anda masukkan salah.',
            ]);
        }

        // Bersihkan catatan gagal dan regenerasi ID session untuk mencegah session fixation
        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        $request->session()->put('last_activity_at', Carbon::now()->getTimestamp());

        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    /**
     * Mengeluarkan pengguna dari session dan memperbarui token CSRF.
     */
    public function logout(Request $request): void
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /**
     * Mengganti kata sandi akun yang sedang masuk.
     *
     * Setelah diganti: ID session diperbarui (cegah session fixation), session di perangkat lain
     * dan seluruh token API dicabut supaya penyusup yang sudah memegang kredensial lama terkunci,
     * lalu kejadian dicatat di log aktivitas.
     */
    public function ubahPassword(User $user, string $passwordBaru, Request $request): void
    {
        DB::transaction(function () use ($user, $passwordBaru): void {
            $user->password = $passwordBaru; // di-hash otomatis oleh cast `hashed`
            $user->save();

            ApiToken::query()->where('user_id', $user->id)->delete();

            ActivityLog::query()->create([
                'user_id' => $user->id,
                'action' => 'password_diubah',
                'description' => "{$user->name} mengganti kata sandi akunnya.",
            ]);
        });

        $request->session()->regenerate();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }
    }

    /**
     * Menentukan URL dashboard tujuan setelah login berdasarkan role dan verifikasi mitra.
     */
    public function redirectUrlFor(User $user): string
    {
        return match ($user->role) {
            'admin' => route('admin.dashboard'),
            'pic' => route('pic.dashboard'),
            'mitra' => $user->is_verified
                ? route('mitra.dashboard')
                : route('mitra.pending'),
            default => route('login'),
        };
    }

    /**
     * Membentuk kunci rate limit unik untuk kombinasi email (huruf kecil) dan alamat IP.
     */
    private function throttleKey(string $email, string $ip): string
    {
        return Str::transliterate(Str::lower($email).'|'.$ip);
    }
}
