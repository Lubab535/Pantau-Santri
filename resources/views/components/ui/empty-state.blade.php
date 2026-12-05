@props([
    'title' => 'Belum ada data',
    'description' => 'Data akan ditampilkan di sini setelah tersedia.',
])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center']) }}>
    <h3 class="text-sm font-semibold text-slate-900">{{ $title }}</h3>
    <p class="mt-2 text-sm text-slate-500">{{ $description }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
