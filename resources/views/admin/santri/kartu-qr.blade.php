@extends('layouts.app')
@section('title', 'Kartu QR Santri')
@section('content')
    <div class="mx-auto flex max-w-3xl flex-col gap-5" data-item-id="{{ $itemId }}">
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <a href="{{ route('admin.students.index') }}" class="text-sm font-medium text-emerald-800 hover:underline">← Kembali ke data santri</a>
            <x-ui.button type="button" data-print-card>Cetak kartu</x-ui.button>
        </div>
        <article class="rounded-2xl border-2 border-emerald-800 bg-white p-6 shadow-sm print:rounded-none print:shadow-none">
            <header class="border-b border-emerald-100 pb-4 text-center">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-800">Pondok Pesantren</p>
                <h1 class="mt-2 text-xl font-bold text-slate-900">Kartu Tanda Santri</h1>
            </header>
            <div class="grid gap-6 py-6 sm:grid-cols-[1fr_auto] sm:items-center">
                <dl class="grid gap-4">
                    <div><dt class="text-xs uppercase tracking-wide text-slate-500">Nama</dt><dd class="mt-1 text-lg font-semibold text-slate-900" data-card-name>Memuat…</dd></div>
                    <div><dt class="text-xs uppercase tracking-wide text-slate-500">NIS</dt><dd class="mt-1 font-medium text-slate-800" data-card-nis></dd></div>
                    <div><dt class="text-xs uppercase tracking-wide text-slate-500">Kamar</dt><dd class="mt-1 text-sm text-slate-800" data-card-room></dd></div>
                </dl>
                <img class="mx-auto size-56" alt="Kode QR kartu santri" data-card-qr>
            </div>
            <p class="border-t border-emerald-100 pt-4 text-center text-xs text-slate-500">Kartu ini digunakan untuk pencatatan absensi santri.</p>
        </article>
    </div>
@endsection
