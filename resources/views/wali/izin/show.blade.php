@extends('layouts.app')
@section('title', 'Detail Izin')
@section('content')
    <div class="mx-auto flex max-w-4xl flex-col gap-5" data-transaction-id="{{ $transactionId }}">
        <a href="{{ route('wali.transactions.index') }}" class="text-sm font-medium text-emerald-800 hover:underline">← Kembali ke daftar izin</a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Detail Izin</h1>
            <p class="mt-1 text-sm text-slate-600">Rincian permohonan, status keputusan saksi, dan dokumen izin.</p>
        </div>
        <section class="flex flex-col gap-4" data-transaction-detail aria-live="polite">
            <x-ui.card><p class="text-sm text-slate-500">Memuat detail izin…</p></x-ui.card>
        </section>
        <div class="flex flex-wrap gap-3">
            <button type="button" class="rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900 disabled:cursor-not-allowed disabled:opacity-50" data-download-document disabled>Unduh dokumen PDF</button>
            <button type="button" class="rounded-lg border border-rose-300 px-4 py-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50" data-cancel-transaction disabled>Batalkan permohonan</button>
        </div>
    </div>
@endsection
