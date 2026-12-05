@extends('layouts.app')
@section('title', 'Nilai Santri')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <h1 class="text-2xl font-bold text-slate-900">Nilai Santri</h1>
        <x-ui.card><x-ui.empty-state title="Daftar nilai" description="Data nilai santri akan ditampilkan di sini." /></x-ui.card>
    </div>
@endsection
