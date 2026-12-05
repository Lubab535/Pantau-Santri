@props([
    'type' => 'button',
    'variant' => 'primary',
])

@php
    $variantClasses = match ($variant) {
        'secondary' => 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
        'danger' => 'bg-rose-700 text-white hover:bg-rose-800',
        'link' => 'bg-transparent text-emerald-800 hover:bg-emerald-50',
        default => 'bg-emerald-700 text-white hover:bg-emerald-800',
    };
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->merge(['class' => 'inline-flex min-h-10 items-center justify-center rounded-lg px-4 py-2 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 disabled:cursor-not-allowed disabled:opacity-60 '.$variantClasses]) }}
>
    {{ $slot }}
</button>
