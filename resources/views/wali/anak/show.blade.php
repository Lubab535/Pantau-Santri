@extends('layouts.app')
@section('title', 'Data Anak')
@section('content')
    <div class="mx-auto flex max-w-5xl flex-col gap-5">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Status dan Data Anak</h1>
            <p class="mt-1 text-sm text-slate-600">Informasi hanya menampilkan santri yang terhubung dengan akun wali ini.</p>
        </div>
        <section class="grid gap-4 md:grid-cols-2" data-children-list aria-live="polite">
            <x-ui.card><p class="text-sm text-slate-500">Memuat data anak…</p></x-ui.card>
        </section>
    </div>
@endsection
