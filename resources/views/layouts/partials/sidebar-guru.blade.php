<div class="flex h-16 items-center gap-3 border-b border-slate-200 px-6">
    <span class="grid size-9 place-items-center rounded-xl bg-emerald-700 text-sm font-bold text-white">PS</span>
    <span class="font-bold text-slate-900">Pantau Santri</span>
</div>
<nav class="flex flex-col gap-1 p-4 text-sm" aria-label="Menu Guru">
    <a class="rounded-lg px-3 py-2.5 font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800" href="{{ route('dashboard.guru') }}">Dashboard</a>
    <a class="rounded-lg px-3 py-2.5 font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800" href="{{ route('guru.students.index') }}">Data Santri</a>
    <a class="rounded-lg px-3 py-2.5 font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800" href="{{ route('guru.grades.index') }}">Nilai</a>
</nav>
