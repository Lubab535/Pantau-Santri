@extends('layouts.app')
@section('title', 'Riwayat Santri')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5" data-item-id="{{ $itemId }}">
        <a data-student-detail-link href="{{ route('shared.students.show', ['id' => $itemId]) }}" class="text-sm font-medium text-emerald-800 hover:underline">← Kembali ke detail santri</a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Riwayat Santri</h1>
            <p class="mt-1 text-sm text-slate-600" data-history-student-name>Memuat aktivitas santri…</p>
        </div>
        <div class="grid gap-5 xl:grid-cols-2">
            <x-ui.card title="Riwayat absensi">
                <x-ui.table :headers="['Waktu', 'Arah', 'Keterlambatan', 'Catatan']" body="history-attendances">
                    <tr><td class="px-4 py-6 text-center text-sm text-slate-500" colspan="4">Memuat riwayat…</td></tr>
                </x-ui.table>
            </x-ui.card>
            <x-ui.card title="Riwayat izin">
                <x-ui.table :headers="['Nomor izin', 'Waktu keluar', 'Waktu kembali', 'Status']" body="history-transactions">
                    <tr><td class="px-4 py-6 text-center text-sm text-slate-500" colspan="4">Memuat riwayat…</td></tr>
                </x-ui.table>
            </x-ui.card>
            <x-ui.card title="Riwayat tagihan">
                <x-ui.table :headers="['Tagihan', 'Jumlah', 'Jatuh tempo', 'Status']" body="history-payments">
                    <tr><td class="px-4 py-6 text-center text-sm text-slate-500" colspan="4">Memuat riwayat…</td></tr>
                </x-ui.table>
            </x-ui.card>
            <x-ui.card title="Riwayat nilai">
                <x-ui.table :headers="['Mata pelajaran', 'Penilaian', 'Semester', 'Nilai']" body="history-grades">
                    <tr><td class="px-4 py-6 text-center text-sm text-slate-500" colspan="4">Memuat riwayat…</td></tr>
                </x-ui.table>
            </x-ui.card>
        </div>
    </div>
@endsection
