<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Pantau Santri - Sistem absensi dan pemantauan santri">
    <title>@yield('title', 'Akun') - Pantau Santri</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased" data-page="{{ $page ?? '' }}">
    <main class="flex min-h-screen items-center justify-center px-4 py-10 sm:px-6">
        <div class="w-full max-w-md">
            <a href="{{ route('web.auth.login') }}" class="mb-8 flex items-center justify-center gap-3">
                <span class="grid size-11 place-items-center rounded-2xl bg-emerald-700 text-lg font-bold text-white">PS</span>
                <span class="text-xl font-bold tracking-tight text-slate-900">Pantau Santri</span>
            </a>
            @include('layouts.partials.flash')
            @yield('content')
            <p class="mt-8 text-center text-xs text-slate-500">Sistem Absensi &amp; Pemantauan Santri</p>
        </div>
    </main>
</body>
</html>
