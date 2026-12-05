@extends('layouts.app')
@section('title', 'Nilai Santri')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold text-slate-900">Nilai Santri</h1>
            <a href="{{ route('guru.grades.form') }}"><x-ui.button>Tambah Nilai</x-ui.button></a>
        </div>
        <x-ui.card><x-ui.empty-state title="Daftar nilai" description="Nilai yang Anda kelola akan ditampilkan di sini." /></x-ui.card>
    </div>
@endsection
