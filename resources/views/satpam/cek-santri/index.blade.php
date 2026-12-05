@extends('layouts.app')
@section('title', 'Cek Santri')
@section('content')
    <div class="mx-auto flex max-w-4xl flex-col gap-5">
        <h1 class="text-2xl font-bold text-slate-900">Cek Status Santri</h1>
        <x-ui.card><x-ui.empty-state title="Pencarian santri" description="Pencarian santri untuk pemeriksaan status akan tersedia di sini." /></x-ui.card>
    </div>
@endsection
