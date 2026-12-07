@extends('layouts.app')
@section('title', 'Detail Izin')
@section('content')
    <div class="mx-auto flex max-w-4xl flex-col gap-5" data-transaction-id="{{ $transactionId }}">
        <a href="{{ route('admin.transactions.index') }}" class="text-sm font-medium text-emerald-800 hover:underline">← Kembali ke daftar izin</a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Detail Izin</h1>
            <p class="mt-1 text-sm text-slate-600">Periksa jadwal dan saksi sebelum memberikan keputusan Pengurus.</p>
        </div>
        <section class="flex flex-col gap-4" data-transaction-detail aria-live="polite">
            <x-ui.card><p class="text-sm text-slate-500">Memuat detail izin…</p></x-ui.card>
        </section>
        <x-ui.card>
            <h2 class="mb-4 text-lg font-semibold text-slate-900" data-witness-role>Keputusan saksi Pengurus</h2>
            <p class="mb-4 text-sm text-slate-600">Keputusan hanya tersedia ketika izin diajukan dan keputusan Pengurus masih menunggu.</p>
            <form class="flex flex-col gap-4" data-reject-form>
                <x-form.textarea name="note" label="Alasan penolakan" rows="3" maxlength="255" placeholder="Wajib diisi jika menolak izin" />
                <div class="flex flex-wrap gap-3">
                    <x-ui.button type="button" data-approve-transaction>Setujui sebagai saksi</x-ui.button>
                    <x-ui.button type="submit" variant="danger">Tolak izin</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
@endsection
