<?php

namespace App\Http\Controllers\Web\Satpam;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard.satpam', [
            'page' => 'dashboard.satpam',
            'role' => 'satpam',
        ]);
    }
}
