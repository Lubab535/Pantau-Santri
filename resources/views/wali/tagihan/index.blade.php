@extends('layouts.app')
@section('title', 'Tagihan Anak')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Tagihan Anak</h1>
            <p class="mt-1 text-sm text-slate-600">Lihat status dan jatuh tempo tagihan santri yang terhubung.</p>
        </div>
        <x-ui.card>
            <form class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-payment-filters>
                <x-form.input name="search" label="Cari tagihan atau anak" placeholder="Nama tagihan, nama, atau NIS" />
                <x-form.select name="status" label="Status pembayaran">
                    <option value="">Semua status</option>
                    <option value="belum_bayar">Belum dibayar</option>
                    <option value="terlambat">Terlambat</option>
                    <option value="lunas">Lunas</option>
                </x-form.select>
                <x-form.input name="due_date_from" label="Jatuh tempo dari" type="date" />
                <div class="flex items-end gap-3">
                    <x-form.input name="due_date_to" label="Jatuh tempo sampai" type="date" />
                    <x-ui.button type="submit">Cari</x-ui.button>
                </div>
            </form>
        </x-ui.card>
        <x-ui.card>
            <x-ui.table :headers="['Tagihan', 'Anak', 'Jumlah', 'Jatuh tempo', 'Status', 'Dibayar pada']">
                <tbody class="divide-y divide-slate-100 bg-white" data-payments-body>
                    <tr><td class="px-4 py-8 text-center text-sm text-slate-500" colspan="6">Memuat tagihan…</td></tr>
                </tbody>
            </x-ui.table>
            <nav class="mt-4 flex items-center justify-between gap-3" data-pagination aria-label="Halaman tagihan">
                <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:opacity-50" data-page-prev disabled>Sebelumnya</button>
                <span class="text-center text-sm text-slate-600" data-page-label>Halaman 1 dari 1 · 0 data</span>
                <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:opacity-50" data-page-next disabled>Berikutnya</button>
            </nav>
        </x-ui.card>
    </div>
@endsection
