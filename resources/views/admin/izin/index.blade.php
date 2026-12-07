@extends('layouts.app')
@section('title', 'Permohonan Izin')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Permohonan Izin</h1>
            <p class="mt-1 text-sm text-slate-600">Tinjau dan putuskan permohonan sebagai saksi Pengurus.</p>
        </div>
        <x-ui.card>
            <form class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" data-transaction-filters>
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
                <x-form.input name="item_id" label="ID santri (opsional)" type="number" min="1" />
                <div class="flex items-end"><x-ui.button type="submit">Terapkan filter</x-ui.button></div>
            </form>
        </x-ui.card>
        <x-ui.card>
            <x-ui.table
                :headers="['Nomor izin', 'Santri', 'Pemohon', 'Keluar', 'Kembali', 'Status', 'Saksi Pengurus', 'Aksi']"
                body="transactions"
                data-detail-url="{{ route('admin.transactions.show', ['id' => '__ID__']) }}"
            >
                    <tr><td class="px-4 py-8 text-center text-sm text-slate-500" colspan="8">Memuat permohonan izin…</td></tr>
            </x-ui.table>
            <nav class="mt-4 flex items-center justify-between gap-3" data-pagination aria-label="Halaman permohonan izin">
                <x-ui.button variant="secondary" data-page-prev disabled>Sebelumnya</x-ui.button>
                <span class="text-center text-sm text-slate-600" data-page-label>Halaman 1 dari 1 · 0 data</span>
                <x-ui.button variant="secondary" data-page-next disabled>Berikutnya</x-ui.button>
            </nav>
        </x-ui.card>
    </div>
@endsection
