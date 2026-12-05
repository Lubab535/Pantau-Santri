@extends('layouts.app')
@section('title', 'Data Anak')
@section('content')
    <div class="mx-auto flex max-w-5xl flex-col gap-5">
        <h1 class="text-2xl font-bold text-slate-900">Data Anak</h1>
        <x-ui.card><x-ui.empty-state title="Informasi anak" description="Biodata dan status keberadaan anak akan dimuat dari API." /></x-ui.card>
    </div>
@endsection
