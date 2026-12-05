@extends('layouts.app')
@section('title', 'Pengguna')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <h1 class="text-2xl font-bold text-slate-900">Kelola Pengguna</h1>
        <x-ui.card><x-ui.empty-state title="Daftar pengguna" description="Daftar akun dan aktivasi pengguna akan ditampilkan di sini." /></x-ui.card>
    </div>
@endsection
