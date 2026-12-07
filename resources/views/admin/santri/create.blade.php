@extends('layouts.app')
@section('title', 'Tambah Santri')
@section('content')
    <div class="mx-auto flex max-w-4xl flex-col gap-5">
        <a href="{{ route('admin.students.index') }}" class="text-sm font-medium text-emerald-800 hover:underline">← Kembali ke data santri</a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900" data-student-form-title>Tambah Santri</h1>
            <p class="mt-1 text-sm text-slate-600">Kode QR dibuat otomatis setelah data santri disimpan.</p>
        </div>
        <x-ui.card>
            <form class="flex flex-col gap-5" data-student-form data-mode="create" data-edit-url="{{ route('admin.students.edit', ['id' => '__ID__']) }}" data-list-url="{{ route('admin.students.index') }}">
                <x-form.student-fields active />
                <x-form.file-upload name="photo" label="Foto santri (opsional, JPG/PNG maksimal 2 MB)" accept="image/jpeg,image/png" data-student-photo />
                <div class="flex flex-wrap gap-3">
                    <x-ui.button type="submit" data-save-student>Simpan data santri</x-ui.button>
                    <a href="{{ route('admin.students.index') }}"><x-ui.button type="button" variant="secondary">Batal</x-ui.button></a>
                </div>
            </form>
        </x-ui.card>
    </div>
@endsection
