@extends('layouts.guest')
@section('title', 'Halaman Tidak Ditemukan')
@section('content')
    <x-ui.card>
        <div class="flex flex-col items-center gap-4 text-center">
            <p class="text-5xl font-bold text-slate-700">404</p>
            <h1 class="text-xl font-semibold text-slate-900">Halaman tidak ditemukan</h1>
            <a href="{{ route('web.auth.login') }}"><x-ui.button variant="secondary">Kembali</x-ui.button></a>
        </div>
    </x-ui.card>
@endsection
