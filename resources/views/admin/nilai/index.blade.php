@extends('layouts.app')
@section('title', 'Nilai Santri')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Nilai Santri</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola nilai dan pencatat; performa santri dihitung otomatis dari rata-rata.</p>
            </div>
            <x-ui.button type="button" data-new-grade>Tambah nilai</x-ui.button>
        </div>
        <x-ui.card>
            <form class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-grade-filters>
                <x-form.input name="search" label="Pencarian" placeholder="Santri, NIS, atau mata pelajaran" />
                <x-form.select name="item_id" label="Santri"><option value="">Semua santri</option></x-form.select>
                <x-form.input name="semester" label="Semester" placeholder="Contoh: 2026/Ganjil" />
                <div class="flex items-end gap-3">
                    <x-form.input name="subject" label="Mata pelajaran" placeholder="Contoh: Matematika" />
                    <x-ui.button type="submit">Cari</x-ui.button>
                </div>
            </form>
        </x-ui.card>
        <x-ui.card>
            <x-ui.table :headers="['Santri', 'Mata pelajaran', 'Penilaian', 'Semester', 'Nilai', 'Guru', 'Aksi']" body="grades">
                    <tr><td class="px-4 py-8 text-center text-sm text-slate-500" colspan="7">Memuat nilai…</td></tr>
            </x-ui.table>
            <nav class="mt-4 flex items-center justify-between gap-3" data-pagination aria-label="Halaman nilai">
                <x-ui.button variant="secondary" data-page-prev disabled>Sebelumnya</x-ui.button>
                <span class="text-center text-sm text-slate-600" data-page-label>Halaman 1 dari 1 · 0 data</span>
                <x-ui.button variant="secondary" data-page-next disabled>Berikutnya</x-ui.button>
            </nav>
        </x-ui.card>
    </div>

    <x-ui.modal id="admin-grade-modal" title="Catat nilai">
        <form class="flex flex-col gap-4" data-admin-grade-form>
            <x-form.select name="item_id" label="Santri" required><option value="">Pilih santri</option></x-form.select>
            <x-form.select name="teacher_id" label="Guru penilai" required><option value="">Pilih guru</option></x-form.select>
            <x-form.input name="subject" label="Mata pelajaran" maxlength="100" required />
            <x-form.input name="assessment" label="Jenis penilaian" maxlength="50" placeholder="Contoh: Harian, UTS, UAS" required />
            <x-form.input name="semester" label="Semester" maxlength="20" placeholder="Contoh: 2026/Ganjil" required />
            <x-form.input name="score" label="Nilai (0–100)" type="number" min="0" max="100" step="0.01" required />
            <x-form.textarea name="notes" label="Catatan" rows="2" maxlength="255" />
            <div class="flex justify-end gap-3">
                <x-ui.button type="button" variant="secondary" data-close-grade-modal>Batal</x-ui.button>
                <x-ui.button type="submit">Simpan nilai</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
@endsection
