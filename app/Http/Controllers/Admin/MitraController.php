<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifyMitraRequest;
use App\Models\User;
use App\Services\AdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MitraController extends Controller
{
    public function __construct(
        private readonly AdminService $adminService
    ) {}

    /**
     * Menampilkan daftar seluruh mitra beserta status verifikasinya.
     */
    public function index(): View
    {
        Gate::authorize('viewAnyMitra', User::class);

        return view('admin.mitra.index', [
            'mitras' => $this->adminService->daftarMitra(10),
        ]);
    }

    /**
     * Memverifikasi akun mitra melalui AdminService.
     */
    public function verify(VerifyMitraRequest $request, User $mitra): RedirectResponse
    {
        $this->adminService->verifikasiMitra($request->user(), $mitra);

        return redirect()
            ->route('admin.mitra.index')
            ->with('success', "Mitra {$mitra->name} berhasil diverifikasi.");
    }

    /**
     * Mencabut status verifikasi akun mitra melalui AdminService.
     */
    public function revoke(VerifyMitraRequest $request, User $mitra): RedirectResponse
    {
        $this->adminService->cabutVerifikasiMitra($request->user(), $mitra);

        return redirect()
            ->route('admin.mitra.index')
            ->with('success', "Verifikasi mitra {$mitra->name} telah dicabut.");
    }
}
