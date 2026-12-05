@extends('layouts.app')
@section('title', 'Nilai Anak')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <h1 class="text-2xl font-bold text-slate-900">Nilai Anak</h1>
        <x-ui.card><x-ui.empty-state title="Daftar nilai" description="Informasi nilai anak akan ditampilkan di sini." /></x-ui.card>
    </div>
@endsection
