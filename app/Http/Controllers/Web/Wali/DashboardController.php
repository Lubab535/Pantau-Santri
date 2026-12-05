<?php

namespace App\Http\Controllers\Web\Wali;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard.wali', [
            'page' => 'dashboard.wali',
            'role' => 'wali',
        ]);
    }
}
