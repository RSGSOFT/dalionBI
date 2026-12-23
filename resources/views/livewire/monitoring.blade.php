<div class="space-y-5" wire:poll.10s>
    <div><h1 class="text-xl font-semibold">Мониторинг</h1><p class="text-sm text-zinc-600">Загрузки по расписанию. Страница обновляется сама каждые 10 секунд.</p></div>

    @if ($schedulerAlive)
        <p class="note note-ok" role="status">Планировщик работает. Последний отклик: {{ \Illuminate\Support\Carbon::parse($seen)->format('d.m.Y H:i') }}.</p>
    @else
        <div class="note note-bad" role="alert">
            <p class="font-medium">Планировщик не работает, поэтому загрузки не начнутся.</p>
            <p>Запустите в папке проекта <code class="font-mono">php artisan schedule:work</code>. {{ $seen ? 'Последний отклик: '.\Illuminate\Support\Carbon::parse($seen)->format('d.m.Y H:i').'.' : 'Откликов ещё не было.' }}</p>
        </div>
    @endif

    <x-stats :items="[
        'Заданий по расписанию' => $total,
        'Требуют внимания' => [$problemCount, $problemCount ? 'warn' : null],
        'Успешно за 24 часа' => $day['success'] ?? 0,
        'С ошибкой за 24 часа' => [$day['failed'] ?? 0, ($day['failed'] ?? 0) ? 'bad' : null],
    ]" />

    <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="size-4 accent-brand" wire:model.live="onlyProblems">Только требующие внимания</label>

    <div class="panel overflow-x-auto"><table class="table">
        <thead><tr><th>Состояние</th><th>Объект</th><th>Последний запуск</th><th class="num">Время</th><th class="num">Записей</th><th>Последний успех</th><th>Следующий запуск</th><th class="num">Успешно за 7 дней</th><th></th></tr></thead>
        <tbody>@forelse ($jobs as $job)
            @php([$o, $run, $state] = [$job['object'], $job['run'], $job['state']])
            <tr wire:key="j-{{ $o->id }}">
                <td><x-status :value="$state" /></td>
                <td class="min-w-72 break-all">{{ $o->entity }}<div class="hint">{{ $o->scheduleLabel() }}</div>
                    @if ($state === 'failed' || $state === 'stopped') <div class="text-xs text-red-700">{{ $run->error }}</div>
                    @elseif ($state === 'stuck') <div class="text-xs text-red-700">Нет отклика с {{ ($run->heartbeat_at ?? $run->started_at ?? $run->created_at)->format('d.m.Y H:i') }}</div>
                    @elseif ($state === 'overdue') <div class="text-xs text-red-700">{{ $busy ? 'Ждёт: идёт другая загрузка' : 'Не началась вовремя' }}</div>
                    @elseif ($state === 'running') <div class="hint">{{ $run->progress }}</div> @endif
                </td>
                <td class="whitespace-nowrap tabular-nums">{{ $run ? ($run->started_at ?? $run->created_at)->format('d.m.Y H:i') : '–' }}</td>
                <td class="num">{{ $run?->started_at ? gmdate('H:i:s', (int) $run->started_at->diffInSeconds($run->finished_at ?? now(), true)) : '–' }}</td>
                <td class="num">{{ $run ? number_format($run->rows_read, 0, ',', ' ') : '–' }}</td>
                <td class="whitespace-nowrap tabular-nums">{{ $o->last_success_at?->format('d.m.Y H:i') ?? 'не было' }}</td>
                <td class="whitespace-nowrap tabular-nums">{{ $o->next_run_at?->format('d.m.Y H:i') ?? '–' }}</td>
                <td class="num">{{ $job['week'] ? $job['week']->good.' из '.$job['week']->total : '–' }}</td>
                <td class="text-right">@unless (in_array($state, ['running', 'queued', 'stuck'])) <button type="button" class="btn-link" wire:click="start({{ $o->id }})">{{ in_array($state, ['failed', 'stopped']) ? 'Продолжить' : 'Запустить' }}</button> @endunless</td>
            </tr>
        @empty <tr><td colspan="9" class="py-8! text-center text-zinc-600">{{ $total ? 'Всё в порядке' : 'Включите объекты с расписанием, и они появятся здесь' }}</td></tr> @endforelse</tbody>
    </table></div>
</div>
