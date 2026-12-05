@props([
    'name',
    'label',
    'options' => [],
])

@php($selectId = $attributes->get('id', $name))

<div class="flex flex-col gap-1.5">
    <label for="{{ $selectId }}" class="text-sm font-medium text-slate-700">{{ $label }}</label>
    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
        {{ $attributes->except('id')->merge(['class' => 'min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/20']) }}
    >
        {{ $slot }}
        @foreach ($options as $value => $optionLabel)
            <option value="{{ $value }}" @selected(old($name) === (string) $value)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @error($name)
        <p class="text-sm text-rose-700">{{ $message }}</p>
    @enderror
</div>
