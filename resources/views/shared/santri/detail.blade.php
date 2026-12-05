@extends('layouts.app')
@section('title', 'Detail Santri')
@section('content')
    <div class="mx-auto flex max-w-5xl flex-col gap-5">
        <h1 class="text-2xl font-bold text-slate-900">Detail Santri</h1>
        <x-ui.card><x-ui.empty-state title="Informasi santri" description="Data santri akan dimuat dari API sesuai hak akses." /></x-ui.card>
    </div>
@endsection
