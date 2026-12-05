@extends('layouts.app')
@section('title', 'Riwayat Santri')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <h1 class="text-2xl font-bold text-slate-900">Riwayat Santri</h1>
        <x-ui.card><x-ui.empty-state title="Riwayat aktivitas" description="Absensi dan riwayat izin santri akan dimuat dari API." /></x-ui.card>
    </div>
@endsection
