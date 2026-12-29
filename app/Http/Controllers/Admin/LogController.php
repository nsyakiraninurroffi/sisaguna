<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ActivityLogFilterRequest;
use App\Services\AdminService;
use Illuminate\View\View;

class LogController extends Controller
{
    public function __construct(
        private readonly AdminService $adminService
    ) {}

    /**
     * Menampilkan daftar activity_logs terbaru dengan filter per aksi.
     */
    public function index(ActivityLogFilterRequest $request): View
    {
        $selectedAction = $request->validated('action');

        return view('admin.logs.index', [
            'logs' => $this->adminService->daftarLog($selectedAction, 20),
            'actions' => $this->adminService->daftarAksiLog(),
            'selectedAction' => $selectedAction,
        ]);
    }
}
