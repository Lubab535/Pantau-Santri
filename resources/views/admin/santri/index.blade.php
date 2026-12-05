@extends('layouts.app')
@section('title', 'Data Santri')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold text-slate-900">Data Santri</h1>
            <a href="{{ route('admin.students.create') }}"><x-ui.button>Tambah Santri</x-ui.button></a>
        </div>
        <x-ui.card><x-ui.empty-state title="Belum ada data santri" description="Data santri akan ditampilkan di sini." /></x-ui.card>
    </div>
@endsection
