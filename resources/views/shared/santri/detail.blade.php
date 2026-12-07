@extends('layouts.app')
@section('title', 'Detail Santri')
@section('content')
    <div class="mx-auto flex max-w-5xl flex-col gap-5" data-item-id="{{ $itemId }}">
        <a href="{{ url()->previous() }}" class="text-sm font-medium text-emerald-800 hover:underline">← Kembali</a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Detail Santri</h1>
            <p class="mt-1 text-sm text-slate-600">Informasi santri sesuai hak akses akun Anda.</p>
        </div>
        <section data-student-detail aria-live="polite">
            <x-ui.card><p class="text-sm text-slate-500">Memuat informasi santri…</p></x-ui.card>
        </section>
        <div class="flex flex-wrap gap-3">
            <a data-student-history-link href="{{ route('shared.students.history', ['id' => $itemId]) }}"><x-ui.button variant="secondary">Lihat riwayat</x-ui.button></a>
        </div>
    </div>
@endsection
