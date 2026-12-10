<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use App\Services\ImpactService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    /**
     * Menampilkan halaman landing publik untuk tamu.
     */
    public function showLanding(ImpactService $impactService): View
    {
        $unduhan = collect((array) config('sisaguna.unduh'))
            ->map(fn ($url) => is_string($url) && preg_match('#^https?://#i', $url) === 1 && filter_var($url, FILTER_VALIDATE_URL) ? $url : null);

        return view('landing', [
            'dampak' => $impactService->ringkasanDampak(),
            'unduhan' => $unduhan,
        ]);
    }

    /**
     * Menampilkan halaman login.
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Memproses login berbasis session melalui AuthService.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $user = $this->authService->login($request);

        return redirect($this->authService->redirectUrlFor($user));
    }

    /**
     * Memproses logout, menghapus session, dan memperbarui token CSRF.
     */
    public function logout(Request $request): RedirectResponse
    {
        $this->authService->logout($request);

        return redirect()->route('login');
    }
}
