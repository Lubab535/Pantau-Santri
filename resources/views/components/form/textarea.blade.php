@props(['name', 'label'])

@php($textareaId = $attributes->get('id', $name))

<div class="flex flex-col gap-1.5">
    <label for="{{ $textareaId }}" class="text-sm font-medium text-slate-700">{{ $label }}</label>
    <textarea
        id="{{ $textareaId }}"
        name="{{ $name }}"
        aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
        {{ $attributes->except('id')->merge(['class' => 'min-h-28 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none placeholder:text-slate-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/20']) }}
    >{{ old($name) }}</textarea>
    @error($name)
        <p class="text-sm text-rose-700">{{ $message }}</p>
    @enderror
</div>
