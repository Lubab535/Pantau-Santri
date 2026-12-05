<div class="flex h-16 items-center gap-3 border-b border-slate-200 px-6">
    <span class="grid size-9 place-items-center rounded-xl bg-emerald-700 text-sm font-bold text-white">PS</span>
    <span class="font-bold text-slate-900">Pantau Santri</span>
</div>
<nav class="flex flex-col gap-1 p-4 text-sm" aria-label="Menu Pengurus">
    <a class="rounded-lg px-3 py-2.5 font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800" href="{{ route('dashboard.admin') }}">Dashboard</a>
    <a class="rounded-lg px-3 py-2.5 font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800" href="{{ route('admin.users.index') }}">Pengguna</a>
    <a class="rounded-lg px-3 py-2.5 font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800" href="{{ route('admin.categories.index') }}">Kategori</a>
    <a class="rounded-lg px-3 py-2.5 font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800" href="{{ route('admin.students.index') }}">Data Santri</a>
    <a class="rounded-lg px-3 py-2.5 font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800" href="{{ route('admin.grades.index') }}">Nilai</a>
    <a class="rounded-lg px-3 py-2.5 font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800" href="{{ route('admin.payments.index') }}">Tagihan</a>
    <a class="rounded-lg px-3 py-2.5 font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800" href="{{ route('admin.transactions.index') }}">Izin Keluar</a>
</nav>
