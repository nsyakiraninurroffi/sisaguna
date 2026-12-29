<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AccountPasswordController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    /**
     * Menampilkan form ganti kata sandi untuk akun yang sedang masuk.
     */
    public function edit(): View
    {
        return view('account.password');
    }

    /**
     * Menyimpan kata sandi baru lalu mengembalikan pengguna ke form dengan pesan sukses.
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $this->authService->ubahPassword($request->user(), $request->validated('password'), $request);

        return redirect()
            ->route('account.password.edit')
            ->with('success', 'Kata sandi berhasil diganti. Perangkat lain dan token API lama dikeluarkan.');
    }
}
