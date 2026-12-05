@props(['paginator'])

@if ($paginator->hasPages())
    <nav class="flex flex-wrap items-center justify-between gap-3" aria-label="Navigasi halaman">
        <p class="text-sm text-slate-600">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </p>
        <div class="flex gap-2">
            @if ($paginator->onFirstPage())
                <span class="rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-400">Sebelumnya</span>
            @else
                <a class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>
            @endif
            @if ($paginator->hasMorePages())
                <a class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>
            @else
                <span class="rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-400">Berikutnya</span>
            @endif
        </div>
    </nav>
@endif
