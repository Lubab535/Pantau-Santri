@extends('layouts.app')
@section('title', 'Izin Keluar')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold text-slate-900">Izin Keluar</h1>
            <a href="{{ route('wali.transactions.create') }}"><x-ui.button>Ajukan Izin</x-ui.button></a>
        </div>
        <x-ui.card><x-ui.empty-state title="Belum ada permohonan izin" description="Permohonan izin anak akan ditampilkan di sini." /></x-ui.card>
    </div>
@endsection
