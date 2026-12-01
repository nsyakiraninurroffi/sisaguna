<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MitraDashboardController extends Controller
{
    /**
     * Menampilkan dashboard placeholder untuk mitra yang sudah terverifikasi.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // Mitra yang belum diverifikasi admin hanya boleh melihat halaman menunggu verifikasi
        if (! $user->is_verified) {
            return redirect()->route('mitra.pending');
        }

        return view('dashboards.mitra', [
            'user' => $user,
        ]);
    }

    /**
     * Menampilkan halaman informasi menunggu verifikasi admin untuk mitra baru.
     */
    public function pending(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // Jika sudah terverifikasi, langsung arahkan ke dashboard mitra
        if ($user->is_verified) {
            return redirect()->route('mitra.dashboard');
        }

        return view('dashboards.mitra-pending', [
            'user' => $user,
        ]);
    }
}
