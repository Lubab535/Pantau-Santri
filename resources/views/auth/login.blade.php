@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="mb-6 flex flex-col gap-2">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Selamat datang</h1>
            <p class="text-sm text-slate-600">Masuk untuk melanjutkan ke Pantau Santri.</p>
        </div>

        <form class="flex flex-col gap-5" data-login-form>
            <x-form.input
                name="email"
                label="Alamat email"
                type="email"
                autocomplete="email"
                placeholder="nama@contoh.com"
                required
            />
            <x-form.input
                name="password"
                label="Kata sandi"
                type="password"
                autocomplete="current-password"
                required
            />
            <x-ui.button type="submit" class="w-full">Masuk</x-ui.button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Belum memiliki akun?
            <a href="{{ route('web.auth.register') }}" class="font-semibold text-emerald-800 hover:text-emerald-900">Daftar</a>
        </p>
    </section>
@endsection
