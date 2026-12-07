@extends('layouts.app')
@section('title', 'Data Santri')
@section('content')
    <div
        class="mx-auto flex max-w-7xl flex-col gap-5"
        data-student-urls
        data-edit-url="{{ route('admin.students.edit', ['id' => '__ID__']) }}"
        data-qr-url="{{ route('admin.students.qr', ['id' => '__ID__']) }}"
        data-detail-url="{{ route('shared.students.show', ['id' => '__ID__']) }}"
        data-history-url="{{ route('shared.students.history', ['id' => '__ID__']) }}"
    >
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Data Santri</h1>
                <p class="mt-1 text-sm text-slate-600">Cari, perbarui, dan cetak kartu QR santri.</p>
            </div>
            <a href="{{ route('admin.students.create') }}"><x-ui.button>Tambah Santri</x-ui.button></a>
        </div>
        <x-ui.card title="Filter santri">
            <form class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" data-student-filters>
                <x-form.input name="search" label="Nama atau NIS" placeholder="Cari nama atau NIS" />
                <x-form.select name="status_category_id" label="Status keberadaan">
                    <option value="">Semua status</option>
                </x-form.select>
                <x-form.select name="tunggakan_category_id" label="Status tunggakan">
                    <option value="">Semua status</option>
                </x-form.select>
                <x-form.select name="performa_category_id" label="Performa belajar">
                    <option value="">Semua kategori</option>
                </x-form.select>
                <x-form.input name="room" label="Kamar" placeholder="Nama/nomor kamar" />
                <div class="flex items-end"><x-ui.button type="submit">Terapkan filter</x-ui.button></div>
            </form>
        </x-ui.card>
        <x-ui.card>
            <x-ui.table :headers="['Santri', 'NIS', 'Kamar', 'Status', 'Tunggakan', 'Performa', 'Aksi']" body="students">
                    <tr><td class="px-4 py-8 text-center text-sm text-slate-500" colspan="7">Memuat data santri…</td></tr>
            </x-ui.table>
            <nav class="mt-4 flex items-center justify-between gap-3" data-pagination aria-label="Halaman santri">
                <x-ui.button variant="secondary" data-page-prev disabled>Sebelumnya</x-ui.button>
                <span class="text-center text-sm text-slate-600" data-page-label>Halaman 1 dari 1 · 0 data</span>
                <x-ui.button variant="secondary" data-page-next disabled>Berikutnya</x-ui.button>
            </nav>
        </x-ui.card>
    </div>
@endsection
