@extends('layouts.app')
@section('title', 'Form Tagihan')
@section('content')
    <div class="mx-auto flex max-w-3xl flex-col gap-5">
        <a href="{{ route('admin.payments.index') }}" class="text-sm font-medium text-emerald-800 hover:underline">← Kembali ke daftar tagihan</a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900" data-payment-form-title>Buat Tagihan</h1>
            <p class="mt-1 text-sm text-slate-600">Tagihan baru dibuat dengan status belum dibayar.</p>
        </div>
        <x-ui.card>
            <form class="flex flex-col gap-4" data-payment-form data-list-url="{{ route('admin.payments.index') }}">
                <x-form.select name="item_id" label="Santri" required><option value="">Memuat daftar santri…</option></x-form.select>
                <x-form.input name="title" label="Judul tagihan" maxlength="100" required />
                <x-form.input name="amount" label="Jumlah (rupiah)" type="number" min="1" step="0.01" required />
                <x-form.input name="due_date" label="Tanggal jatuh tempo" type="date" required />
                <x-form.textarea name="note" label="Catatan" rows="3" maxlength="255" />
                <div class="flex flex-wrap gap-3">
                    <x-ui.button type="submit">Simpan tagihan</x-ui.button>
                    <a href="{{ route('admin.payments.index') }}"><x-ui.button type="button" variant="secondary">Batal</x-ui.button></a>
                </div>
            </form>
        </x-ui.card>
    </div>
@endsection
