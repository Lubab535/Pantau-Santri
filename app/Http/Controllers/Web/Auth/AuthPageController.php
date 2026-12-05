<?php

namespace App\Http\Controllers\Web\Auth;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AuthPageController extends Controller
{
    public function home(): View
    {
        return view('auth.login', ['page' => 'auth.login']);
    }

    public function login(): View
    {
        return view('auth.login', ['page' => 'auth.login']);
    }

    public function register(): View
    {
        return view('auth.register', ['page' => 'auth.register']);
    }
}
