<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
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
    public function showLanding(): View
    {
        return view('landing');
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
