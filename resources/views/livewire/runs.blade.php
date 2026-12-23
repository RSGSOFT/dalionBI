<div class="space-y-4" @if ($busy) wire:poll.5s @endif>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <h1 class="text-xl font-semibold">Журнал загрузок</h1>
        <select class="field w-auto!" wire:model.live="status" aria-label="Состояние">
            <option value="">Все состояния</option><option value="success">Успешно</option><option value="failed">Ошибка</option><option value="running">Идёт</option><option value="queued">В очереди</option><option value="stopped">Остановлено</option>
        </select>
    </div>
    <div class="panel overflow-x-auto"><table class="table">
        <thead><tr><th>Начало</th><th>Данные</th><th>Загрузка</th><th>Состояние</th><th class="num">Записей</th><th class="num">Время</th><th>Подробности</th><th></th></tr></thead>
        <tbody>@forelse ($runs as $run)
            <tr wire:key="r-{{ $run->id }}">
                <td class="whitespace-nowrap tabular-nums">{{ ($run->started_at ?? $run->created_at)->format('d.m.Y H:i:s') }}</td>
                <td class="min-w-48 break-all">{{ $run->object->label() }}</td>
                <td class="whitespace-nowrap">{{ $run->modeLabel() }}<div class="hint">{{ $run->trigger === 'schedule' ? 'по расписанию' : 'вручную' }}</div></td>
                <td><x-status :value="$run->status" /></td>
                <td class="num">{{ number_format($run->rows_read, 0, ',', ' ') }}@if ($run->source_count !== null && $run->source_count != $run->rows_read)<div class="hint">в 1С {{ number_format($run->source_count, 0, ',', ' ') }}</div>@endif</td>
                <td class="num">{{ $run->started_at ? gmdate('H:i:s', (int) $run->started_at->diffInSeconds($run->finished_at ?? now(), true)) : '–' }}</td>
                <td class="min-w-56 break-words {{ $run->status === 'failed' ? 'text-red-700' : 'text-zinc-600' }}">{{ $run->error ?? $run->progress }}</td>
                <td>@if (in_array($run->status, ['failed', 'stopped'])) <button type="button" class="btn-link" wire:click="resume({{ $run->id }})">Продолжить</button> @endif</td>
            </tr>
        @empty <tr><td colspan="8" class="py-8! text-center text-zinc-600">Загрузок ещё не было</td></tr> @endforelse</tbody>
    </table></div>
    {{ $runs->links() }}
</div>
