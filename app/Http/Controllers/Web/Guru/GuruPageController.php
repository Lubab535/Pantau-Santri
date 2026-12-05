<?php

namespace App\Http\Controllers\Web\Guru;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class GuruPageController extends Controller
{
    public function students(): View
    {
        return view('guru.santri.index', ['page' => 'guru.santri.index', 'role' => 'guru']);
    }

    public function grades(): View
    {
        return view('guru.nilai.index', ['page' => 'guru.nilai.index', 'role' => 'guru']);
    }

    public function gradeForm(): View
    {
        return view('guru.nilai.form', ['page' => 'guru.nilai.form', 'role' => 'guru']);
    }
}
