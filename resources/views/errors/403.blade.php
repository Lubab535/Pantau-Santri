@extends('layouts.guest')
@section('title', 'Akses Ditolak')
@section('content')
    <x-ui.card>
        <div class="flex flex-col items-center gap-4 text-center">
            <p class="text-5xl font-bold text-rose-700">403</p>
            <h1 class="text-xl font-semibold text-slate-900">Anda tidak memiliki akses ke halaman ini</h1>
            <a href="{{ route('web.auth.login') }}"><x-ui.button variant="secondary">Kembali ke halaman masuk</x-ui.button></a>
        </div>
    </x-ui.card>
@endsection
