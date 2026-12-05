@extends('layouts.guest')
@section('title', 'Kesalahan Server')
@section('content')
    <x-ui.card>
        <div class="flex flex-col items-center gap-4 text-center">
            <p class="text-5xl font-bold text-slate-700">500</p>
            <h1 class="text-xl font-semibold text-slate-900">Terjadi kesalahan pada server</h1>
            <p class="text-sm text-slate-600">Silakan coba kembali beberapa saat lagi.</p>
            <a href="{{ route('web.auth.login') }}"><x-ui.button variant="secondary">Kembali</x-ui.button></a>
        </div>
    </x-ui.card>
@endsection
