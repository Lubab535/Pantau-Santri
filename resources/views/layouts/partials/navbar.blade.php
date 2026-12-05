<header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">
    <div class="flex items-center gap-3">
        @if (in_array($role ?? '', ['admin', 'satpam', 'guru', 'wali'], true))
            <button
                type="button"
                class="inline-flex size-10 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 lg:hidden"
                aria-label="Buka navigasi"
                @click="sidebarOpen = true"
            >
                <span aria-hidden="true">☰</span>
            </button>
        @endif
        <span class="text-sm font-semibold text-slate-800">@yield('title', 'Dashboard')</span>
    </div>
    <div class="flex items-center gap-3">
        @if (isset($page) && ! str_starts_with($page, 'auth.') && ! str_starts_with($page, 'errors.'))
            <a href="{{ route('shared.notifications') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900">
                Notifikasi
            </a>
            <button
                type="button"
                data-auth-logout
                class="rounded-lg px-3 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50"
            >
                Keluar
            </button>
        @endif
    </div>
</header>
