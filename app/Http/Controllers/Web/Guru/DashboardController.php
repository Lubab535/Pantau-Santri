<?php

namespace App\Http\Controllers\Web\Guru;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard.guru', [
            'page' => 'dashboard.guru',
            'role' => 'guru',
        ]);
    }
}
