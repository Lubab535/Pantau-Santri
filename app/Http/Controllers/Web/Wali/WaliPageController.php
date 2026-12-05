<?php

namespace App\Http\Controllers\Web\Wali;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class WaliPageController extends Controller
{
    public function child(): View
    {
        return view('wali.anak.show', ['page' => 'wali.anak.show', 'role' => 'wali']);
    }

    public function transactions(): View
    {
        return view('wali.izin.index', ['page' => 'wali.izin.index', 'role' => 'wali']);
    }

    public function createTransaction(): View
    {
        return view('wali.izin.create', ['page' => 'wali.izin.create', 'role' => 'wali']);
    }

    public function transaction(string $id): View
    {
        return view('wali.izin.show', ['page' => 'wali.izin.show', 'role' => 'wali', 'transactionId' => $id]);
    }

    public function payments(): View
    {
        return view('wali.tagihan.index', ['page' => 'wali.tagihan.index', 'role' => 'wali']);
    }

    public function grades(): View
    {
        return view('wali.nilai.index', ['page' => 'wali.nilai.index', 'role' => 'wali']);
    }
}
