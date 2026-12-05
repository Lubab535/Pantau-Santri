@extends('layouts.guest')

@section('title', 'Daftar')

@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="mb-6 flex flex-col gap-2">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Buat akun</h1>
            <p class="text-sm text-slate-600">Isi data untuk mendaftar ke Pantau Santri.</p>
        </div>

        <form class="flex flex-col gap-5" data-register-form>
            <x-form.input name="name" label="Nama lengkap" autocomplete="name" maxlength="100" required />
            <x-form.input name="email" label="Alamat email" type="email" autocomplete="email" maxlength="150" required />
            <x-form.input name="phone" label="Nomor telepon" type="tel" autocomplete="tel" maxlength="20" />
            <x-form.select name="role" label="Daftar sebagai" required>
                <option value="wali" @selected(old('role', 'wali') === 'wali')>Wali santri</option>
                <option value="satpam" @selected(old('role') === 'satpam')>Satpam</option>
                <option value="guru" @selected(old('role') === 'guru')>Guru</option>
            </x-form.select>
            <div data-wali-nis>
                <x-form.input name="nis" label="NIS santri" maxlength="20" required />
                <p class="mt-1 text-xs text-slate-500">NIS digunakan untuk menghubungkan akun dengan data santri.</p>
            </div>
            <x-form.input name="password" label="Kata sandi" type="password" autocomplete="new-password" minlength="8" required />
            <x-form.input name="password_confirmation" label="Ulangi kata sandi" type="password" autocomplete="new-password" minlength="8" required />
            <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">
                Akun guru dan satpam hanya dapat digunakan setelah diaktifkan admin.
            </p>
            <x-ui.button type="submit" class="w-full">Daftar</x-ui.button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Sudah memiliki akun?
            <a href="{{ route('web.auth.login') }}" class="font-semibold text-emerald-800 hover:text-emerald-900">Masuk</a>
        </p>
    </section>
@endsection
