@extends('layouts.app')
@section('title', 'Nilai Anak')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Nilai Anak</h1>
            <p class="mt-1 text-sm text-slate-600">Lihat nilai akademik dan catatan guru.</p>
        </div>
        <x-ui.card>
            <form class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-grade-filters>
                <x-form.input name="search" label="Cari mata pelajaran atau anak" placeholder="Mata pelajaran, nama, atau NIS" />
                <x-form.input name="semester" label="Semester" placeholder="Contoh: 2026/Ganjil" />
                <x-form.input name="subject" label="Mata pelajaran" placeholder="Contoh: Matematika" />
                <div class="flex items-end">
                    <x-ui.button type="submit">Terapkan filter</x-ui.button>
                </div>
            </form>
        </x-ui.card>
        <x-ui.card>
            <x-ui.table :headers="['Anak', 'Mata pelajaran', 'Penilaian', 'Semester', 'Nilai', 'Guru', 'Catatan']">
                <tbody class="divide-y divide-slate-100 bg-white" data-grades-body>
                    <tr><td class="px-4 py-8 text-center text-sm text-slate-500" colspan="7">Memuat nilai…</td></tr>
                </tbody>
            </x-ui.table>
            <nav class="mt-4 flex items-center justify-between gap-3" data-pagination aria-label="Halaman nilai">
                <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:opacity-50" data-page-prev disabled>Sebelumnya</button>
                <span class="text-center text-sm text-slate-600" data-page-label>Halaman 1 dari 1 · 0 data</span>
                <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:opacity-50" data-page-next disabled>Berikutnya</button>
            </nav>
        </x-ui.card>
    </div>
@endsection
