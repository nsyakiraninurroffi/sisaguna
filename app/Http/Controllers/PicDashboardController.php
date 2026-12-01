<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class PicDashboardController extends Controller
{
    /**
     * Menampilkan dashboard placeholder untuk role PIC sekolah.
     */
    public function index(Request $request): View
    {
        return view('dashboards.pic', [
            'user' => $request->user(),
        ]);
    }
}
