@extends('layouts.app')
@section('title', 'Kategori')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Kategori</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola kategori status, tunggakan, dan performa belajar.</p>
            </div>
            <x-ui.button type="button" data-new-category>Tambah kategori</x-ui.button>
        </div>
        <x-ui.card>
            <form class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" data-category-filters>
                <x-form.input name="search" label="Cari nama kategori" placeholder="Nama kategori" />
                <x-form.select name="type" label="Jenis kategori">
                    <option value="">Semua jenis</option>
                    <option value="status_keberadaan">Status keberadaan</option>
                    <option value="tunggakan">Tunggakan</option>
                    <option value="performa_belajar">Performa belajar</option>
                </x-form.select>
                <div class="flex items-end"><x-ui.button type="submit">Terapkan filter</x-ui.button></div>
            </form>
        </x-ui.card>
        <x-ui.card>
            <x-ui.table :headers="['Nama', 'Jenis', 'Keterangan', 'Warna', 'Aksi']" body="categories">
                    <tr><td class="px-4 py-8 text-center text-sm text-slate-500" colspan="5">Memuat kategori…</td></tr>
            </x-ui.table>
            <nav class="mt-4 flex items-center justify-between gap-3" data-pagination aria-label="Halaman kategori">
                <x-ui.button variant="secondary" data-page-prev disabled>Sebelumnya</x-ui.button>
                <span class="text-center text-sm text-slate-600" data-page-label>Halaman 1 dari 1 · 0 data</span>
                <x-ui.button variant="secondary" data-page-next disabled>Berikutnya</x-ui.button>
            </nav>
        </x-ui.card>
    </div>

    <x-ui.modal id="category-modal" title="Kategori">
        <form class="flex flex-col gap-4" data-category-form>
            <x-form.input name="name" label="Nama kategori" maxlength="100" required />
            <x-form.select name="type" label="Jenis kategori" required>
                <option value="status_keberadaan">Status keberadaan</option>
                <option value="tunggakan">Tunggakan</option>
                <option value="performa_belajar">Performa belajar</option>
            </x-form.select>
            <x-form.input name="description" label="Keterangan" maxlength="255" />
            <x-form.input name="color" label="Warna (contoh: #16a34a)" maxlength="20" />
            <div class="flex justify-end gap-3">
                <x-ui.button type="button" variant="secondary" data-close-category-modal>Batal</x-ui.button>
                <x-ui.button type="submit">Simpan kategori</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
@endsection
