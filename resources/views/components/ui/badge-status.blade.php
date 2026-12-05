@props(['status'])

@php
    $statusClasses = match ($status) {
        'Di Dalam', 'Lunas', 'disetujui', 'setuju', 'selesai' => 'bg-emerald-100 text-emerald-800',
        'Izin', 'diajukan', 'menunggu', 'belum_bayar', 'berlangsung' => 'bg-amber-100 text-amber-800',
        'Di Luar', 'terlambat', 'ditolak', 'tolak' => 'bg-rose-100 text-rose-800',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold '.$statusClasses]) }}>
    {{ $status }}
</span>
