@extends('layouts.app')
@section('title', 'Permohonan Izin')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <h1 class="text-2xl font-bold text-slate-900">Permohonan Izin</h1>
        <x-ui.card><x-ui.empty-state title="Daftar permohonan izin" description="Permohonan izin menunggu keputusan saksi pengurus akan ditampilkan di sini." /></x-ui.card>
    </div>
@endsection
