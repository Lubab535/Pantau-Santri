<?php

namespace App\Http\Controllers\Web\Satpam;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class SatpamPageController extends Controller
{
    public function scan(): View
    {
        return view('satpam.scan.index', ['page' => 'satpam.scan.index', 'role' => 'satpam']);
    }

    public function checkStudent(): View
    {
        return view('satpam.cek-santri.index', ['page' => 'satpam.cek-santri.index', 'role' => 'satpam']);
    }

    public function attendances(): View
    {
        return view('satpam.absensi.index', ['page' => 'satpam.absensi.index', 'role' => 'satpam']);
    }

    public function transactions(): View
    {
        return view('satpam.izin.index', ['page' => 'satpam.izin.index', 'role' => 'satpam']);
    }

    public function transaction(string $id): View
    {
        return view('satpam.izin.show', ['page' => 'satpam.izin.show', 'role' => 'satpam', 'transactionId' => $id]);
    }
}
