@props(['items'])
{{-- items: label => value, or label => [value, tone], tone: bad | warn --}}
<dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    @foreach ($items as $label => $item)
        @php([$value, $tone] = array_pad((array) $item, 2, null))
        <div class="panel px-4 py-3">
            <dt class="text-xs font-medium text-zinc-600">{{ $label }}</dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums {{ ['bad' => 'text-red-700', 'warn' => 'text-amber-700'][$tone] ?? 'text-zinc-900' }}">{{ $value }}</dd>
        </div>
    @endforeach
</dl>
