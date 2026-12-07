@extends('layouts.app')
@section('title', 'Nilai Santri')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Nilai Santri</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola nilai yang Anda catat; nilai santri lain tetap dapat dilihat.</p>
            </div>
            <a href="{{ route('guru.grades.form') }}"><x-ui.button>Tambah Nilai</x-ui.button></a>
        </div>
        <x-ui.card>
            <form class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-grade-filters>
                <x-form.input name="search" label="Pencarian" placeholder="Santri, NIS, atau mata pelajaran" />
                <x-form.input name="semester" label="Semester" placeholder="Contoh: 2026/Ganjil" />
                <x-form.input name="subject" label="Mata pelajaran" placeholder="Contoh: Matematika" />
                <div class="flex items-end"><x-ui.button type="submit">Cari</x-ui.button></div>
            </form>
        </x-ui.card>
        <x-ui.card>
            <x-ui.table :headers="['Santri', 'Mata pelajaran', 'Penilaian', 'Semester', 'Nilai', 'Guru', 'Aksi']" body="grades">
                <tr><td class="px-4 py-8 text-center text-sm text-slate-500" colspan="7">Memuat nilai…</td></tr>
            </x-ui.table>
            <nav class="mt-4 flex items-center justify-between gap-3" data-pagination aria-label="Halaman nilai">
                <x-ui.button variant="secondary" data-page-prev disabled>Sebelumnya</x-ui.button>
                <span class="text-center text-sm text-slate-600" data-page-label>Halaman 1 dari 1 · 0 data</span>
                <x-ui.button variant="secondary" data-page-next disabled>Berikutnya</x-ui.button>
            </nav>
        </x-ui.card>
    </div>
    <div class="hidden" data-grade-form-url="{{ route('guru.grades.form') }}"></div>
@endsection
