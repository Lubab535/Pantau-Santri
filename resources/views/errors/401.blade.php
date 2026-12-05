@extends('layouts.guest')
@section('title', 'Autentikasi Diperlukan')
@section('content')
    <x-ui.card>
        <div class="flex flex-col items-center gap-4 text-center">
            <p class="text-5xl font-bold text-emerald-800">401</p>
            <h1 class="text-xl font-semibold text-slate-900">Silakan masuk terlebih dahulu</h1>
            <a href="{{ route('web.auth.login') }}"><x-ui.button>Ke halaman masuk</x-ui.button></a>
        </div>
    </x-ui.card>
@endsection
