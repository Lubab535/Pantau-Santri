<?php

namespace App\Http\Controllers\Web\Shared;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class SharedPageController extends Controller
{
    public function notifications(): View
    {
        return view('shared.notifikasi.index', ['page' => 'shared.notifikasi.index']);
    }

    public function studentHistory(string $id): View
    {
        return view('shared.riwayat.santri', ['page' => 'shared.riwayat.santri', 'itemId' => $id]);
    }

    public function student(string $id): View
    {
        return view('shared.santri.detail', ['page' => 'shared.santri.detail', 'itemId' => $id]);
    }
}
