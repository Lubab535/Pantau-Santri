@extends('layouts.app')
@section('title', 'Tagihan')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold text-slate-900">Tagihan</h1>
            <a href="{{ route('admin.payments.form') }}"><x-ui.button>Buat Tagihan</x-ui.button></a>
        </div>
        <x-ui.card><x-ui.empty-state title="Belum ada tagihan" description="Daftar tagihan santri akan ditampilkan di sini." /></x-ui.card>
    </div>
@endsection
