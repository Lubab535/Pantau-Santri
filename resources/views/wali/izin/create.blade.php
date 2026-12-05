@extends('layouts.app')
@section('title', 'Ajukan Izin')
@section('content')
    <div class="mx-auto flex max-w-3xl flex-col gap-5">
        <h1 class="text-2xl font-bold text-slate-900">Ajukan Izin Keluar</h1>
        <x-ui.card><x-ui.empty-state title="Form pengajuan izin" description="Form pengajuan izin keluar akan disiapkan pada tahap berikutnya." /></x-ui.card>
    </div>
@endsection
