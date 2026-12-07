@props(['headers' => [], 'body' => null])

<div class="overflow-x-auto rounded-xl border border-slate-200">
    <table {{ $attributes->merge(['class' => 'min-w-full divide-y divide-slate-200 text-left text-sm']) }}>
        @if (count($headers) > 0)
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    @foreach ($headers as $header)
                        <th scope="col" class="whitespace-nowrap px-4 py-3">{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody
            class="divide-y divide-slate-100 bg-white"
            @if ($body) data-{{ $body }}-body @endif
        >
            {{ $slot }}
        </tbody>
    </table>
</div>
