@extends('layouts.app')
@section('title', 'Kartu QR Santri')
@section('content')
    <div class="mx-auto flex max-w-3xl flex-col gap-5">
        <h1 class="text-2xl font-bold text-slate-900">Kartu Tanda Santri</h1>
        <x-ui.card><x-ui.empty-state title="Kartu QR santri" description="Data kartu dan kode QR akan dimuat dari API." /></x-ui.card>
    </div>
@endsection
