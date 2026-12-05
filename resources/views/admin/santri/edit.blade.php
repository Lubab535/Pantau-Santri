@extends('layouts.app')
@section('title', 'Ubah Data Santri')
@section('content')
    <div class="mx-auto flex max-w-3xl flex-col gap-5">
        <h1 class="text-2xl font-bold text-slate-900">Ubah Data Santri</h1>
        <x-ui.card><x-ui.empty-state title="Form data santri" description="Data santri akan dimuat dari API untuk diedit." /></x-ui.card>
    </div>
@endsection
