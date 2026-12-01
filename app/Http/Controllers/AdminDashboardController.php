<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Menampilkan dashboard placeholder untuk role admin.
     */
    public function index(Request $request): View
    {
        return view('dashboards.admin', [
            'user' => $request->user(),
        ]);
    }
}
