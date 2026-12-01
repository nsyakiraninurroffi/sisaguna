<?php

namespace App\Http\Controllers;

use App\Services\ImpactService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly ImpactService $impactService
    ) {}

    /**
     * Menampilkan dashboard dampak dan ringkasan untuk role admin.
     */
    public function index(Request $request): View
    {
        return view('dashboards.admin', [
            'user' => $request->user(),
            'impact' => $this->impactService->ringkasanDampak(),
        ]);
    }
}
