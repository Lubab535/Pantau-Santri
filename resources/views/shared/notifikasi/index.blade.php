@extends('layouts.app')
@section('title', 'Notifikasi')
@section('content')
    <div class="mx-auto flex max-w-5xl flex-col gap-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Notifikasi</h1>
                <p class="mt-1 text-sm text-slate-600">Informasi penting untuk akun Anda.</p>
            </div>
            <x-ui.button type="button" variant="secondary" data-mark-all-read>Tandai semua dibaca</x-ui.button>
        </div>
        <x-ui.card>
            <form class="grid gap-4 sm:grid-cols-[1fr_1fr_auto]" data-notification-filters>
                <x-form.input name="search" label="Pencarian" placeholder="Judul atau isi notifikasi" />
                <x-form.select name="is_read" label="Status">
                    <option value="">Semua notifikasi</option>
                    <option value="0">Belum dibaca</option>
                    <option value="1">Sudah dibaca</option>
                </x-form.select>
                <div class="flex items-end"><x-ui.button type="submit">Terapkan</x-ui.button></div>
            </form>
        </x-ui.card>
        <section class="flex flex-col gap-3" data-notifications-list aria-live="polite">
            <x-ui.card><p class="text-sm text-slate-500">Memuat notifikasi…</p></x-ui.card>
        </section>
        <nav class="flex items-center justify-between gap-3" data-pagination aria-label="Halaman notifikasi">
            <x-ui.button variant="secondary" data-page-prev disabled>Sebelumnya</x-ui.button>
            <span class="text-center text-sm text-slate-600" data-page-label>Halaman 1 dari 1 · 0 data</span>
            <x-ui.button variant="secondary" data-page-next disabled>Berikutnya</x-ui.button>
        </nav>
    </div>
@endsection
