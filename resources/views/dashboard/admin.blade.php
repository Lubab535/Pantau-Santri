@extends('layouts.app')

@section('title', 'Dashboard Pengurus')

@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-6">
        <div>
            <p class="text-sm font-semibold text-emerald-800">PENGURUS</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Dashboard</h1>
            <p class="mt-2 text-sm text-slate-600">Ringkasan data operasional pesantren.</p>
        </div>
        <div data-dashboard-metrics aria-live="polite">
            <x-ui.empty-state title="Memuat ringkasan" description="Data dashboard sedang dimuat." />
        </div>
    </div>
@endsection
