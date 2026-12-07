@extends('layouts.app')
@section('title', 'Pengguna')
@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Kelola Pengguna</h1>
            <p class="mt-1 text-sm text-slate-600">Perbarui profil, aktifkan akun baru, atau hapus akun yang tidak digunakan.</p>
        </div>
        <x-ui.card title="Filter pengguna">
            <form class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-user-filters>
                <x-form.input name="search" label="Pencarian" placeholder="Nama, email, atau nomor telepon" />
                <x-form.select name="role" label="Peran">
                    <option value="">Semua peran</option>
                    <option value="admin">Pengurus</option>
                    <option value="satpam">Satpam</option>
                    <option value="guru">Guru</option>
                    <option value="wali">Wali</option>
                </x-form.select>
                <x-form.select name="is_active" label="Status akun">
                    <option value="">Semua status</option>
                    <option value="1">Aktif</option>
                    <option value="0">Menunggu aktivasi</option>
                </x-form.select>
                <div class="flex items-end"><x-ui.button type="submit">Terapkan filter</x-ui.button></div>
            </form>
        </x-ui.card>
        <x-ui.card>
            <x-ui.table :headers="['Nama', 'Email', 'Telepon', 'Peran', 'Status', 'Aksi']" body="users">
                    <tr><td class="px-4 py-8 text-center text-sm text-slate-500" colspan="6">Memuat pengguna…</td></tr>
            </x-ui.table>
            <nav class="mt-4 flex items-center justify-between gap-3" data-pagination aria-label="Halaman pengguna">
                <x-ui.button variant="secondary" data-page-prev disabled>Sebelumnya</x-ui.button>
                <span class="text-center text-sm text-slate-600" data-page-label>Halaman 1 dari 1 · 0 data</span>
                <x-ui.button variant="secondary" data-page-next disabled>Berikutnya</x-ui.button>
            </nav>
        </x-ui.card>
    </div>

    <x-ui.modal id="user-edit-modal" title="Ubah data pengguna">
        <form class="flex flex-col gap-4" data-user-edit-form>
            <x-form.input name="name" label="Nama" maxlength="100" required />
            <x-form.input name="email" label="Email" type="email" maxlength="150" required />
            <x-form.input name="phone" label="Nomor telepon" maxlength="20" />
            <x-form.select name="role" label="Peran" required>
                <option value="admin">Pengurus</option>
                <option value="satpam">Satpam</option>
                <option value="guru">Guru</option>
                <option value="wali">Wali</option>
            </x-form.select>
            <div class="flex justify-end gap-3">
                <x-ui.button type="button" variant="secondary" data-close-user-modal>Batal</x-ui.button>
                <x-ui.button type="submit">Simpan perubahan</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
@endsection
