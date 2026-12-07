@extends('layouts.app')
@section('title', 'Ubah Data Santri')
@section('content')
    <div class="mx-auto flex max-w-4xl flex-col gap-5" data-item-id="{{ $itemId }}">
        <a href="{{ route('admin.students.index') }}" class="text-sm font-medium text-emerald-800 hover:underline">← Kembali ke data santri</a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Ubah Data Santri</h1>
            <p class="mt-1 text-sm text-slate-600" data-student-qr-token></p>
        </div>
        <x-ui.card>
            <form class="flex flex-col gap-5" data-student-form data-mode="edit" data-list-url="{{ route('admin.students.index') }}">
                <x-form.student-fields />
                <div class="flex flex-wrap gap-3">
                    <x-ui.button type="submit" data-save-student>Simpan perubahan</x-ui.button>
                    <a href="{{ route('admin.students.index') }}"><x-ui.button type="button" variant="secondary">Batal</x-ui.button></a>
                </div>
            </form>
        </x-ui.card>
        <x-ui.card title="Foto santri" description="Format JPG atau PNG, ukuran maksimal 2 MB.">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                <img class="hidden size-28 rounded-xl object-cover" alt="Foto santri" data-student-photo-preview>
                <form class="flex flex-1 flex-col gap-4" data-photo-form>
                    <x-form.file-upload name="photo" label="Pilih foto baru" accept="image/jpeg,image/png" required />
                    <div><x-ui.button type="submit">Unggah foto</x-ui.button></div>
                </form>
            </div>
        </x-ui.card>
    </div>
@endsection
