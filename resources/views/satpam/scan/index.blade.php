@extends('layouts.app')
@section('title', 'Pindai QR Santri')
@section('content')
    <div class="mx-auto flex max-w-xl flex-col gap-5">
        <div>
            <p class="text-sm font-semibold text-emerald-800">ABSENSI SATPAM</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Pindai QR Santri</h1>
            <p class="mt-2 text-sm text-slate-600">Gunakan kamera belakang perangkat atau masukkan kode dari kartu santri.</p>
        </div>

        <x-ui.card title="Pemindai kamera">
            <div id="qr-reader" class="min-h-56 w-full overflow-hidden rounded-xl bg-slate-100"></div>
            <p class="mt-3 text-sm text-slate-600" data-scan-message aria-live="polite">Kamera belum diaktifkan.</p>
            <div class="mt-4 flex flex-wrap gap-3">
                <x-ui.button type="button" data-camera-start>Aktifkan kamera</x-ui.button>
                <x-ui.button type="button" variant="secondary" data-camera-stop disabled>Hentikan kamera</x-ui.button>
            </div>
        </x-ui.card>

        <x-ui.card title="Input manual" description="Gunakan jika kamera tidak tersedia atau izin kamera ditolak.">
            <form class="flex flex-col gap-3 sm:flex-row sm:items-end" data-qr-form>
                <div class="min-w-0 flex-1">
                    <x-form.input name="qr_code" label="Kode QR" placeholder="Contoh: PS-…" autocomplete="off" required />
                </div>
                <x-ui.button type="submit">Catat absensi</x-ui.button>
            </form>
        </x-ui.card>

        <article class="hidden rounded-2xl border border-emerald-200 bg-emerald-50 p-5" data-scan-result aria-live="polite">
            <p class="text-sm font-semibold text-emerald-800" data-result-message></p>
            <p class="mt-2 text-lg font-bold text-slate-900" data-result-name></p>
            <p class="mt-1 text-sm text-slate-700" data-result-details></p>
        </article>
    </div>
@endsection
