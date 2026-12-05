<?php

namespace App\Http\Controllers\Web\Shared;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ErrorPageController extends Controller
{
    public function forbidden(): View
    {
        return view('errors.403', ['page' => 'errors.403']);
    }

    public function notFound(): View
    {
        return view('errors.404', ['page' => 'errors.404']);
    }

    public function unauthorized(): View
    {
        return view('errors.401', ['page' => 'errors.401']);
    }

    public function internalServerError(): Response
    {
        return response()->view('errors.500', ['page' => 'errors.500'], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}
