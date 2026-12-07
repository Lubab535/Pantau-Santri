@extends('layouts.app')
@section('title', 'Data Santri')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Data Santri</h1>
            <p class="mt-1 text-sm text-slate-600">Cari santri dan lihat biodata sesuai akses akun Anda.</p>
        </div>
        <x-ui.card>
            <form class="grid gap-4 sm:grid-cols-[1fr_auto]" data-student-filters>
                <x-form.input name="search" label="Pencarian santri" placeholder="Nama atau NIS" />
                <div class="flex items-end"><x-ui.button type="submit">Cari</x-ui.button></div>
            </form>
        </x-ui.card>
        <x-ui.card>
            <x-ui.table :headers="['Santri', 'NIS', 'Kamar', 'Status', 'Tunggakan', 'Performa']" body="students">
                <tr><td class="px-4 py-8 text-center text-sm text-slate-500" colspan="6">Memuat data santri…</td></tr>
            </x-ui.table>
            <nav class="mt-4 flex items-center justify-between gap-3" data-pagination aria-label="Halaman data santri">
                <x-ui.button variant="secondary" data-page-prev disabled>Sebelumnya</x-ui.button>
                <span class="text-center text-sm text-slate-600" data-page-label>Halaman 1 dari 1 · 0 data</span>
                <x-ui.button variant="secondary" data-page-next disabled>Berikutnya</x-ui.button>
            </nav>
        </x-ui.card>
    </div>
    <div class="hidden"
        data-student-detail-url="{{ route('shared.students.show', ['id' => '__ID__']) }}"
        data-student-history-url="{{ route('shared.students.history', ['id' => '__ID__']) }}"
    ></div>
@endsection
