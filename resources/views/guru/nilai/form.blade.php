@extends('layouts.app')
@section('title', 'Form Nilai')
@section('content')
    <div class="mx-auto flex max-w-3xl flex-col gap-5">
        <a href="{{ route('guru.grades.index') }}" class="text-sm font-medium text-emerald-800 hover:underline">← Kembali ke daftar nilai</a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900" data-grade-form-title>Tambah Nilai</h1>
            <p class="mt-1 text-sm text-slate-600">Guru hanya dapat mengubah atau menghapus nilai yang dicatatnya.</p>
        </div>
        <x-ui.card>
            <form class="flex flex-col gap-4" data-guru-grade-form data-list-url="{{ route('guru.grades.index') }}">
                <x-form.select name="item_id" label="Santri" required><option value="">Memuat daftar santri…</option></x-form.select>
                <x-form.input name="subject" label="Mata pelajaran" maxlength="100" required />
                <x-form.input name="assessment" label="Jenis penilaian" maxlength="50" placeholder="Contoh: Harian, UTS, UAS" required />
                <x-form.input name="semester" label="Semester" maxlength="20" placeholder="Contoh: 2026/Ganjil" required />
                <x-form.input name="score" label="Nilai (0–100)" type="number" min="0" max="100" step="0.01" required />
                <x-form.textarea name="notes" label="Catatan" rows="3" maxlength="255" />
                <div class="flex flex-wrap gap-3">
                    <x-ui.button type="submit">Simpan nilai</x-ui.button>
                    <a href="{{ route('guru.grades.index') }}"><x-ui.button type="button" variant="secondary">Batal</x-ui.button></a>
                </div>
            </form>
        </x-ui.card>
    </div>
@endsection
