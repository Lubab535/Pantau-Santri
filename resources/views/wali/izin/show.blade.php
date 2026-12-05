@extends('layouts.app')
@section('title', 'Detail Izin')
@section('content')
    <div class="mx-auto flex max-w-4xl flex-col gap-5">
        <h1 class="text-2xl font-bold text-slate-900">Detail Izin</h1>
        <x-ui.card><x-ui.empty-state title="Status permohonan izin" description="Rincian, keputusan saksi, dan dokumen izin akan dimuat dari API." /></x-ui.card>
    </div>
@endsection
