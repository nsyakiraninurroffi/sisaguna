<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminService;
use App\Services\ImpactService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ImpactService $impactService,
        private readonly AdminService $adminService
    ) {}

    /**
     * Menampilkan dashboard dampak, panel mitra perlu verifikasi, dan ringkasan untuk role admin.
     */
    public function index(Request $request): View
    {
        $unverifiedMitras = $this->adminService->daftarMitra(10)
            ->getCollection()
            ->where('is_verified', false)
            ->values();

        return view('dashboards.admin', [
            'user' => $request->user(),
            'impact' => $this->impactService->ringkasanDampak(),
            'unverifiedMitras' => $unverifiedMitras,
        ]);
    }
}
