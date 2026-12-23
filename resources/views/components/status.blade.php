@props(['value', 'label' => null])
@php
    $map = [
        'success' => ['Успешно', 'bg-emerald-50 text-emerald-800 ring-emerald-600/25', 'bg-emerald-600'],
        'failed' => ['Ошибка', 'bg-red-50 text-red-800 ring-red-600/25', 'bg-red-600'],
        'stuck' => ['Зависла', 'bg-red-50 text-red-800 ring-red-600/25', 'bg-red-600'],
        'overdue' => ['Просрочена', 'bg-amber-50 text-amber-900 ring-amber-600/30', 'bg-amber-500'],
        'stopped' => ['Остановлено', 'bg-amber-50 text-amber-900 ring-amber-600/30', 'bg-amber-500'],
        'running' => ['Идёт', 'bg-blue-50 text-blue-800 ring-blue-600/25', 'bg-blue-600'],
        'queued' => ['В очереди', 'bg-zinc-100 text-zinc-700 ring-zinc-500/20', 'bg-zinc-400'],
    ];
    [$text, $badge, $dot] = $map[$value] ?? ['Ещё нет', 'bg-zinc-100 text-zinc-600 ring-zinc-500/20', 'bg-zinc-300'];
@endphp
<span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap ring-1 ring-inset {{ $badge }}"><span class="size-1.5 rounded-full {{ $dot }}" aria-hidden="true"></span>{{ $label ?? $text }}</span>
