@php $picked = $wholeGroup ? $found : count($selected); $ids = $objects->pluck('id')->all(); @endphp
<div class="space-y-4" @if ($busy) wire:poll.5s @endif>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-xl font-semibold">{{ $info['label'] }}</h1><p class="text-sm text-zinc-600">{{ $info['about'] }} Включено {{ $enabledCount }} из {{ $groupCount }}.</p></div>
        <div class="flex flex-wrap gap-2">
            <input class="field w-64!" type="search" wire:model.live.debounce.300ms="search" placeholder="Найти данные" aria-label="Поиск">
            <select class="field w-auto!" wire:model.live="filter" aria-label="Показать">
                <option value="all">Все</option><option value="reports">Нужные для отчётов</option><option value="enabled">Включённые</option><option value="failed">С ошибкой</option>
            </select>
        </div>
    </div>
    <p class="note border-zinc-200 bg-white text-zinc-700">Включите то, что нужно в отчётах. Включённые данные загружаются из 1С сами, по расписанию. В 1С ничего не меняется.</p>
    <div aria-live="polite">@if ($message) <p class="note note-ok">{{ $message }}</p> @endif</div>

    @if ($picked)
        <div class="panel sticky top-16 z-10 space-y-3 border-zinc-400 p-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="mr-2 text-sm font-medium">Выбрано: {{ $picked }}</span>
                @if (! $wholeGroup && $found > count($selected)) <button type="button" class="btn-link underline" wire:click="$set('wholeGroup', true)">Выбрать все найденные ({{ $found }})</button> @endif
                <button type="button" class="btn" wire:click="bulkEnable(true)">Включить</button>
                <button type="button" class="btn" wire:click="bulkEnable(false)">Выключить</button>
                <button type="button" class="btn" wire:click="$toggle('bulkOpen')">Изменить расписание</button>
                <button type="button" class="btn" wire:click="bulkRun(false)">Загрузить сейчас</button>
                <button type="button" class="btn-link" wire:click="$set('selected', []); $set('wholeGroup', false)">Снять выбор</button>
            </div>
            @if ($bulkOpen)
                <form wire:submit="bulkSchedule" class="max-w-md space-y-3 border-t border-zinc-200 pt-3">
                    <x-schedule-fields :type="$scheduleType" />
                    <button class="btn btn-main">Применить к выбранным</button>
                </form>
            @endif
        </div>
    @endif

    <div class="panel overflow-x-auto">
        <table class="table">
            <thead><tr>
                <th class="w-8"><input type="checkbox" class="size-4 accent-brand" aria-label="Выбрать страницу" wire:click="togglePage(@js($ids))" @checked($ids && ! array_diff(array_map('strval', $ids), $selected))></th>
                <th>Данные</th><th>Загружать</th><th>Состояние</th><th><span class="sr-only">Действия</span></th>
            </tr></thead>
            <tbody>
            @forelse ($objects as $o)
                @php $run = $o->runs->first(); @endphp
                <tr wire:key="o-{{ $o->id }}">
                    <td><input type="checkbox" class="size-4 accent-brand" value="{{ $o->id }}" wire:model.live="selected" aria-label="Выбрать: {{ $o->label() }}"></td>
                    <td class="min-w-72">
                        <div class="font-medium">{{ $o->label() }}@if ($o->neededForReports()) <span class="ml-1.5 rounded-full bg-zinc-100 px-2 py-0.5 text-xs font-medium whitespace-nowrap text-zinc-700">нужно для отчётов</span>@endif</div>
                        @if ($o->about()) <div class="text-sm text-zinc-600">{{ $o->about() }}</div> @endif
                        @if ($o->published === false) <div class="text-xs text-red-700">1С не отдаёт эти данные. Добавьте объект в публикацию OData.</div> @endif
                    </td>
                    <td class="min-w-48">
                        <div class="flex items-start gap-2.5">
                            <button type="button" role="switch" aria-checked="{{ $o->enabled ? 'true' : 'false' }}" aria-label="Загружать: {{ $o->label() }}" wire:click="toggle({{ $o->id }})"
                                class="relative h-5 w-9 shrink-0 rounded-full transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-500 {{ $o->enabled ? 'bg-emerald-600' : 'bg-zinc-300' }}">
                                <span class="absolute top-0.5 size-4 rounded-full bg-white transition-all {{ $o->enabled ? 'left-4.5' : 'left-0.5' }}"></span>
                            </button>
                            @if ($o->enabled) <div><div>{{ $o->scheduleLabel() }}</div>@if ($o->next_run_at) <div class="hint">следующая {{ $o->next_run_at->format('d.m H:i') }}</div> @endif</div>
                            @else <span class="text-zinc-600">Выключено</span> @endif
                        </div>
                    </td>
                    <td class="min-w-56">
                        @if ($run)
                            <x-status :value="$run->status" /><div class="hint mt-1">{{ $run->progress }}</div>
                        @elseif ($o->last_status === 'failed')
                            <x-status value="failed" /><div class="mt-1 max-w-xs text-xs break-words text-red-700">{{ $o->last_error }}</div>
                        @elseif ($o->history_done_at)
                            <x-status value="success" label="Загружено" /><div class="hint mt-1">{{ number_format($o->rows_count ?? 0, 0, ',', ' ') }} записей · {{ $o->last_success_at?->format('d.m.Y H:i') }}</div>
                            @if ($o->last_error) <div class="hint max-w-xs break-words">{{ $o->last_error }}</div> @endif
                        @elseif ($o->last_success_at)
                            <x-status value="overdue" label="Только проверка" /><div class="hint mt-1">Загружено до 100 записей. Для отчётов нужна полная загрузка.</div>
                        @else
                            <x-status value="new" label="Не загружено" />
                        @endif
                    </td>
                    <td class="text-right whitespace-nowrap">
                        @if ($run) <button type="button" class="btn" wire:click="stop({{ $o->id }})">{{ $run->stop_requested ? 'Останавливается…' : 'Остановить' }}</button>
                        @else <button type="button" class="btn" wire:click="runNow({{ $o->id }})">Загрузить сейчас</button> @endif
                        <button type="button" class="btn-link" wire:click="edit({{ $o->id }})">Настроить</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8! text-center text-zinc-600">Ничего не найдено</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $objects->links() }}

    @if ($current)
        <div class="fixed inset-0 z-50 flex justify-end bg-zinc-950/40" wire:click.self="$set('editing', null)" x-data @keydown.escape.window="$wire.set('editing', null)">
            <form wire:submit="save" role="dialog" aria-modal="true" aria-labelledby="edit-title" class="h-full w-full max-w-lg space-y-5 overflow-y-auto bg-white p-6 shadow-xl" x-trap.noscroll="true">
                <div><h2 id="edit-title" class="text-lg font-semibold">{{ $current->label() }}</h2>@if ($current->about()) <p class="text-sm text-zinc-600">{{ $current->about() }}</p> @endif</div>
                <x-schedule-fields :type="$scheduleType" />
                @if ($current->byDate())
                    <div><label class="label" for="historyFrom">Загрузить историю начиная с</label><input class="field" id="historyFrom" type="date" wire:model="historyFrom">@error('historyFrom') <p class="error" role="alert">{{ $message }}</p> @enderror<p class="hint mt-1">Если пусто, с {{ \App\Models\SyncObject::defaultHistoryFrom()->format('d.m.Y') }}. После изменения даты нажмите «Загрузить всю историю».</p></div>
                @endif

                @php($open = $more || $errors->hasAny(['recentDays', 'pageSize', 'sliceDays']))
                <div class="border-t border-zinc-200 pt-4">
                    <button type="button" class="btn-link -ml-1.5" wire:click="$toggle('more')" aria-expanded="{{ $open ? 'true' : 'false' }}">{{ $open ? 'Скрыть подробные настройки' : 'Подробные настройки' }}</button>
                    @if ($open)
                        <div class="mt-3 space-y-4">
                            @if ($current->byDate())
                                <div><label class="label" for="recentDays">Перепроверять последние, дней</label><input class="field" id="recentDays" type="number" wire:model="recentDays">@error('recentDays') <p class="error" role="alert">{{ $message }}</p> @enderror<p class="hint mt-1">Раз в сутки, после 02:00, эти дни читаются заново, чтобы учесть исправления в 1С. Остальные загрузки по интервалу начинают со дня последней загруженной записи, обычно это один день.</p></div>
                            @endif
                            @if ($current->kind === 'ref')
                                <div><label class="label" for="pageSize">Записей в одном запросе к 1С, не больше</label><input class="field" id="pageSize" type="number" wire:model="pageSize">@error('pageSize') <p class="error" role="alert">{{ $message }}</p> @enderror<p class="hint mt-1">Система сама уменьшает запрос, когда 1С отвечает медленно.</p></div>
                            @elseif ($current->kind === 'period')
                                <div><label class="label" for="sliceDays">Дней в одном запросе к 1С, не больше</label><input class="field" id="sliceDays" type="number" wire:model="sliceDays">@error('sliceDays') <p class="error" role="alert">{{ $message }}</p> @enderror<p class="hint mt-1">Система сама уменьшает запрос, когда 1С отвечает медленно.</p></div>
                            @endif
                            <dl class="space-y-1 text-xs text-zinc-600">
                                <div><dt class="inline">Объект в 1С:</dt> <dd class="inline font-mono break-all">{{ $current->entity }}</dd></div>
                                <div><dt class="inline">Таблица в хранилище:</dt> <dd class="inline font-mono break-all">{{ $current->table_name ?? 'нет, хранится как JSON' }}</dd></div>
                            </dl>
                            @unless ($current->history_done_at) <button type="button" class="btn" wire:click="runNow({{ $current->id }}, 'sample')">Проверить на 100 записях</button> @endunless
                        </div>
                    @endif
                </div>
                <div class="flex flex-wrap justify-between gap-2 border-t border-zinc-200 pt-4">
                    <div>@if ($current->byDate()) <button type="button" class="btn" wire:click="loadHistory">Загрузить всю историю</button> @endif</div>
                    <div class="flex gap-2"><button type="button" class="btn" wire:click="$set('editing', null)">Отмена</button><button class="btn btn-main">Сохранить</button></div>
                </div>
            </form>
        </div>
    @endif
</div>
