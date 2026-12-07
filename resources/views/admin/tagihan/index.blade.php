@extends('layouts.app')
@section('title', 'Tagihan')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Tagihan</h1>
                <p class="mt-1 text-sm text-slate-600">Buat, perbarui, dan catat pembayaran tagihan santri.</p>
            </div>
            <a href="{{ route('admin.payments.form') }}"><x-ui.button>Buat Tagihan</x-ui.button></a>
        </div>
        <x-ui.card>
            <form class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-payment-filters>
                <x-form.input name="search" label="Pencarian" placeholder="Judul tagihan, santri, atau NIS" />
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
            <x-ui.table :headers="['Tagihan', 'Santri', 'Jumlah', 'Jatuh tempo', 'Status', 'Dibayar oleh', 'Aksi']" body="payments">
                    <tr><td class="px-4 py-8 text-center text-sm text-slate-500" colspan="7">Memuat tagihan…</td></tr>
            </x-ui.table>
            <nav class="mt-4 flex items-center justify-between gap-3" data-pagination aria-label="Halaman tagihan">
                <x-ui.button variant="secondary" data-page-prev disabled>Sebelumnya</x-ui.button>
                <span class="text-center text-sm text-slate-600" data-page-label>Halaman 1 dari 1 · 0 data</span>
                <x-ui.button variant="secondary" data-page-next disabled>Berikutnya</x-ui.button>
            </nav>
        </x-ui.card>
    </div>
    <div data-payment-form-url="{{ route('admin.payments.form') }}" class="hidden"></div>
@endsection
