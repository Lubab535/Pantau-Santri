@extends('layouts.app')
@section('title', 'Notifikasi')
@section('content')
    <div class="mx-auto flex max-w-5xl flex-col gap-5">
        <h1 class="text-2xl font-bold text-slate-900">Notifikasi</h1>
        <x-ui.card><x-ui.empty-state title="Belum ada notifikasi" description="Notifikasi akun Anda akan ditampilkan di sini." /></x-ui.card>
    </div>
@endsection
