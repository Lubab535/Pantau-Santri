@extends('layouts.app')
@section('title', 'Izin Keluar')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Izin Keluar</h1>
                <p class="mt-1 text-sm text-slate-600">Pantau keputusan kedua saksi dan status izin anak.</p>
            </div>
            <a href="{{ route('wali.transactions.create') }}"><x-ui.button>Ajukan Izin</x-ui.button></a>
        </div>
        <x-ui.card>
            <form class="flex flex-col gap-3 sm:flex-row sm:items-end" data-transaction-filters>
                <x-form.select name="status" label="Status izin">
                    <option value="">Semua status</option>
                    <option value="diajukan">Diajukan</option>
                    <option value="disetujui">Disetujui</option>
                    <option value="ditolak">Ditolak</option>
                    <option value="berlangsung">Berlangsung</option>
                    <option value="terlambat">Terlambat</option>
                    <option value="selesai">Selesai</option>
                    <option value="dibatalkan">Dibatalkan</option>
                </x-form.select>
                <x-ui.button type="submit">Terapkan filter</x-ui.button>
            </form>
        </x-ui.card>
        <x-ui.card>
            <x-ui.table :headers="['Nomor izin', 'Anak', 'Waktu keluar', 'Waktu kembali', 'Status', 'Keputusan saksi', 'Aksi']">
                <tbody
                    class="divide-y divide-slate-100 bg-white"
                    data-transactions-body
                    data-detail-url="{{ route('wali.transactions.show', ['id' => '__ID__']) }}"
                >
                    <tr><td class="px-4 py-8 text-center text-sm text-slate-500" colspan="7">Memuat permohonan izin…</td></tr>
                </tbody>
            </x-ui.table>
            <nav class="mt-4 flex items-center justify-between gap-3" data-pagination aria-label="Halaman izin">
                <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:opacity-50" data-page-prev disabled>Sebelumnya</button>
                <span class="text-center text-sm text-slate-600" data-page-label>Halaman 1 dari 1 · 0 data</span>
                <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:opacity-50" data-page-next disabled>Berikutnya</button>
            </nav>
        </x-ui.card>
    </div>
@endsection
