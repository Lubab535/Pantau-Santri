@extends('layouts.app')
@section('title', 'Riwayat Absensi')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Riwayat Absensi</h1>
            <p class="mt-1 text-sm text-slate-600">Lihat catatan masuk dan keluar santri.</p>
        </div>
        <x-ui.card title="Filter absensi">
            <form class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-attendance-filters>
                <x-form.input name="date" label="Tanggal" type="date" />
                <x-form.input name="item_id" label="ID santri (opsional)" type="number" min="1" />
                <x-form.select name="is_late" label="Keterlambatan">
                    <option value="">Semua</option>
                    <option value="1">Terlambat</option>
                    <option value="0">Tepat waktu</option>
                </x-form.select>
                <div class="flex items-end">
                    <x-ui.button type="submit">Terapkan filter</x-ui.button>
                </div>
            </form>
        </x-ui.card>
        <x-ui.card>
            <x-ui.table :headers="['Waktu', 'Santri', 'NIS', 'Arah', 'Status', 'Petugas', 'Nomor izin']">
                <tbody class="divide-y divide-slate-100 bg-white" data-attendances-body>
                    <tr><td class="px-4 py-8 text-center text-sm text-slate-500" colspan="7">Memuat absensi…</td></tr>
                </tbody>
            </x-ui.table>
            <nav class="mt-4 flex items-center justify-between gap-3" data-pagination aria-label="Halaman absensi">
                <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:opacity-50" data-page-prev disabled>Sebelumnya</button>
                <span class="text-center text-sm text-slate-600" data-page-label>Halaman 1 dari 1 · 0 data</span>
                <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:opacity-50" data-page-next disabled>Berikutnya</button>
            </nav>
        </x-ui.card>
    </div>
@endsection
