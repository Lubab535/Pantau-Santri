<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Pantau Santri - Sistem absensi dan pemantauan santri">
    <title>@yield('title', 'Dashboard') - Pantau Santri</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="min-h-screen bg-slate-50 text-slate-900 antialiased"
    data-page="{{ $page ?? '' }}"
    data-role="{{ $role ?? '' }}"
    data-dashboard-url="{{ isset($role) ? route('dashboard.'.$role) : '' }}"
    x-data="{ sidebarOpen: false }"
>
    <div class="min-h-screen lg:flex">
        <div
            x-cloak
            x-show="sidebarOpen"
            x-transition.opacity
            class="fixed inset-0 z-30 bg-slate-950/50 lg:hidden"
            aria-hidden="true"
            @click="sidebarOpen = false"
        ></div>

        @if (in_array($role ?? '', ['admin', 'satpam', 'guru', 'wali'], true))
            <aside
                class="fixed inset-y-0 left-0 z-40 w-72 -translate-x-full border-r border-slate-200 bg-white transition-transform lg:static lg:translate-x-0"
                :class="{ 'translate-x-0': sidebarOpen }"
                aria-label="Navigasi utama"
            >
                @include('layouts.partials.sidebar-'.$role)
            </aside>
        @endif

        <div class="flex min-h-screen min-w-0 flex-1 flex-col">
            @include('layouts.partials.navbar')
            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                @include('layouts.partials.flash')
                @yield('content')
            </main>
            <footer class="border-t border-slate-200 bg-white px-4 py-4 text-center text-xs text-slate-500 sm:px-6">
                Pantau Santri &copy; {{ date('Y') }}
            </footer>
        </div>
    </div>
</body>
</html>
