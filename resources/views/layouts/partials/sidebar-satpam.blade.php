<div class="flex h-16 items-center gap-3 border-b border-slate-200 px-6">
    <span class="grid size-9 place-items-center rounded-xl bg-emerald-700 text-sm font-bold text-white">PS</span>
    <span class="font-bold text-slate-900">Pantau Santri</span>
</div>
<nav class="flex flex-col gap-1 p-4 text-sm" aria-label="Menu Satpam">
    <a class="rounded-lg px-3 py-2.5 font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800" href="{{ route('dashboard.satpam') }}">Dashboard</a>
    <a class="rounded-lg px-3 py-2.5 font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800" href="{{ route('satpam.scan.index') }}">Pindai QR</a>
    <a class="rounded-lg px-3 py-2.5 font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800" href="{{ route('satpam.students.check') }}">Cek Santri</a>
    <a class="rounded-lg px-3 py-2.5 font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800" href="{{ route('satpam.attendances.index') }}">Absensi</a>
    <a class="rounded-lg px-3 py-2.5 font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800" href="{{ route('satpam.transactions.index') }}">Izin Keluar</a>
</nav>
