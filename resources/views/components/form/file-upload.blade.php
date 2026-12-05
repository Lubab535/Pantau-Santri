@props([
    'name',
    'label',
    'accept' => 'image/jpeg,image/png',
])

@php($inputId = $attributes->get('id', $name))

<div class="flex flex-col gap-1.5">
    <label for="{{ $inputId }}" class="text-sm font-medium text-slate-700">{{ $label }}</label>
    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="file"
        accept="{{ $accept }}"
        aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
        {{ $attributes->except('id')->merge(['class' => 'block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-700 file:mr-4 file:border-0 file:bg-emerald-50 file:px-4 file:py-2.5 file:font-semibold file:text-emerald-800 hover:file:bg-emerald-100']) }}
    >
    @error($name)
        <p class="text-sm text-rose-700">{{ $message }}</p>
    @enderror
</div>
