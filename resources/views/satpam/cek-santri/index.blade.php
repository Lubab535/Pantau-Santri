@extends('layouts.app')
@section('title', 'Cek Santri')
@section('content')
    <div class="mx-auto flex max-w-5xl flex-col gap-5">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Cek Status Santri</h1>
            <p class="mt-1 text-sm text-slate-600">Cari berdasarkan nama atau NIS untuk memeriksa status keberadaan santri.</p>
        </div>

        <x-ui.card>
            <form class="flex flex-col gap-3 sm:flex-row sm:items-end" data-student-search>
                <div class="min-w-0 flex-1">
                    <x-form.input name="search" label="Nama atau NIS" placeholder="Masukkan nama atau NIS" autocomplete="off" />
                </div>
                <x-ui.button type="submit">Cari santri</x-ui.button>
            </form>
        </x-ui.card>

        <section class="grid gap-4 sm:grid-cols-2" data-student-results aria-live="polite">
            <p class="text-sm text-slate-500">Masukkan nama atau NIS untuk memulai pencarian.</p>
        </section>
        <nav class="flex items-center justify-between gap-3" data-pagination aria-label="Halaman hasil santri">
            <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:opacity-50" data-page-prev disabled>Sebelumnya</button>
            <span class="text-center text-sm text-slate-600" data-page-label>Halaman 1 dari 1 · 0 data</span>
            <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:opacity-50" data-page-next disabled>Berikutnya</button>
        </nav>
    </div>
@endsection
