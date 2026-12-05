@props(['id', 'title'])

<div
    id="{{ $id }}"
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === $el.id) open = true"
    x-on:close-modal.window="if ($event.detail === $el.id) open = false"
    x-on:keydown.escape.window="open = false"
    x-cloak
    x-show="open"
    class="fixed inset-0 z-50 grid place-items-center overflow-y-auto bg-slate-950/50 p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
>
    <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl" x-on:click.outside="open = false">
        <div class="mb-5 flex items-center justify-between gap-4">
            <h2 id="{{ $id }}-title" class="text-lg font-semibold text-slate-900">{{ $title }}</h2>
            <button type="button" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100" aria-label="Tutup" @click="open = false">✕</button>
        </div>
        {{ $slot }}
    </div>
</div>
