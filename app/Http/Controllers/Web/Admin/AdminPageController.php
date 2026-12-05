<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AdminPageController extends Controller
{
    public function users(): View
    {
        return view('admin.pengguna.index', ['page' => 'admin.pengguna.index', 'role' => 'admin']);
    }

    public function categories(): View
    {
        return view('admin.kategori.index', ['page' => 'admin.kategori.index', 'role' => 'admin']);
    }

    public function students(): View
    {
        return view('admin.santri.index', ['page' => 'admin.santri.index', 'role' => 'admin']);
    }

    public function createStudent(): View
    {
        return view('admin.santri.create', ['page' => 'admin.santri.create', 'role' => 'admin']);
    }

    public function editStudent(string $id): View
    {
        return view('admin.santri.edit', ['page' => 'admin.santri.edit', 'role' => 'admin', 'itemId' => $id]);
    }

    public function studentQr(string $id): View
    {
        return view('admin.santri.kartu-qr', ['page' => 'admin.santri.kartu-qr', 'role' => 'admin', 'itemId' => $id]);
    }

    public function grades(): View
    {
        return view('admin.nilai.index', ['page' => 'admin.nilai.index', 'role' => 'admin']);
    }

    public function payments(): View
    {
        return view('admin.tagihan.index', ['page' => 'admin.tagihan.index', 'role' => 'admin']);
    }

    public function paymentForm(): View
    {
        return view('admin.tagihan.form', ['page' => 'admin.tagihan.form', 'role' => 'admin']);
    }

    public function transactions(): View
    {
        return view('admin.izin.index', ['page' => 'admin.izin.index', 'role' => 'admin']);
    }

    public function transaction(string $id): View
    {
        return view('admin.izin.show', ['page' => 'admin.izin.show', 'role' => 'admin', 'transactionId' => $id]);
    }
}
