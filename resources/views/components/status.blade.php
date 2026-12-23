@props(['value', 'label' => null])
@php
    $map = [
        'success' => ['Успешно', 'bg-emerald-600'], 'failed' => ['Ошибка', 'bg-red-600'],
        'running' => ['Идёт', 'bg-blue-600'], 'queued' => ['В очереди', 'bg-zinc-400'], 'stopped' => ['Остановлено', 'bg-amber-500'],
    ];
    [$text, $color] = $map[$value] ?? ['Ещё нет', 'bg-zinc-300'];
@endphp
<span class="inline-flex items-center gap-1.5 whitespace-nowrap"><span class="size-2 rounded-full {{ $color }}" aria-hidden="true"></span>{{ $label ?? $text }}</span>
