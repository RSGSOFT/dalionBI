@php $picked = $wholeGroup ? $found : count($selected); $ids = $objects->pluck('id')->all(); @endphp
<div class="space-y-4" @if ($busy) wire:poll.5s @endif>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-xl font-semibold break-all">{{ ['Catalog' => 'Справочники', 'Document' => 'Документы', 'AccumulationRegister' => 'Регистры накопления', 'InformationRegister' => 'Регистры сведений'][$prefix] ?? $prefix }}</h1><p class="text-sm text-zinc-600">Включено {{ $enabledCount }} из {{ $groupCount }}</p></div>
        <div class="flex flex-wrap gap-2">
            <input class="field w-64!" type="search" wire:model.live.debounce.300ms="search" placeholder="Название или таблица" aria-label="Поиск">
            <select class="field w-auto!" wire:model.live="filter" aria-label="Показать">
                <option value="all">Все</option><option value="enabled">Включённые</option><option value="table">Со своей таблицей</option><option value="failed">С ошибкой</option>
            </select>
        </div>
    </div>
    <div aria-live="polite">@if ($message) <p class="note note-ok">{{ $message }}</p> @endif</div>

    @if ($picked)
        <div class="panel sticky top-16 z-10 space-y-3 border-zinc-400 p-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="mr-2 text-sm font-medium">Выбрано: {{ $picked }}</span>
                @if (! $wholeGroup && $found > count($selected)) <button type="button" class="btn-link underline" wire:click="$set('wholeGroup', true)">Выбрать все найденные ({{ $found }})</button> @endif
                <button type="button" class="btn" wire:click="bulkEnable(true)">Включить</button>
                <button type="button" class="btn" wire:click="bulkEnable(false)">Выключить</button>
                <button type="button" class="btn" wire:click="$toggle('bulkOpen')">Изменить расписание</button>
                <button type="button" class="btn" wire:click="bulkRun(true)">Проба 100</button>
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
                <th>Вкл</th><th>Объект</th><th>Расписание</th><th>Последняя загрузка</th><th class="num">Записей</th><th><span class="sr-only">Действия</span></th>
            </tr></thead>
            <tbody>
            @forelse ($objects as $o)
                @php $run = $o->runs->first(); @endphp
                <tr wire:key="o-{{ $o->id }}">
                    <td><input type="checkbox" class="size-4 accent-brand" value="{{ $o->id }}" wire:model.live="selected" aria-label="Выбрать {{ $o->name }}"></td>
                    <td>
                        <button type="button" role="switch" aria-checked="{{ $o->enabled ? 'true' : 'false' }}" aria-label="Загружать {{ $o->name }}" wire:click="toggle({{ $o->id }})"
                            class="relative h-5 w-9 rounded-full transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-500 {{ $o->enabled ? 'bg-emerald-600' : 'bg-zinc-300' }}">
                            <span class="absolute top-0.5 size-4 rounded-full bg-white transition-all {{ $o->enabled ? 'left-4.5' : 'left-0.5' }}"></span>
                        </button>
                    </td>
                    <td class="min-w-56">
                        <div class="font-medium break-all">{{ $o->name }}</div>
                        <div class="hint break-words">{{ $o->table_name ?? 'без таблицы: хранится как JSON' }}@if ($o->children) · строки: {{ implode(', ', $o->children) }}@endif</div>
                        @if ($o->published === false) <div class="text-xs text-red-700">Не опубликован в OData</div> @endif
                    </td>
                    <td class="min-w-40"><div>{{ $o->scheduleLabel() }}</div>@if ($o->next_run_at) <div class="hint">следующая {{ $o->next_run_at->format('d.m H:i') }}</div> @endif</td>
                    <td class="min-w-48">
                        @if ($run)
                            <x-status :value="$run->status" /><div class="hint">{{ $run->progress }}</div>
                        @else
                            <x-status :value="$o->last_status" />
                            @if ($o->last_success_at) <div class="hint">{{ $o->last_success_at->format('d.m.Y H:i') }}@unless ($o->history_done_at) · только проба@endunless</div> @endif
                            @if ($o->last_error) <div class="max-w-xs text-xs break-words {{ $o->last_status === 'failed' ? 'text-red-700' : 'text-zinc-600' }}">{{ $o->last_error }}</div> @endif
                        @endif
                    </td>
                    <td class="num">{{ $o->rows_count === null ? '–' : number_format($o->rows_count, 0, ',', ' ') }}</td>
                    <td class="text-right whitespace-nowrap">
                        @if ($run)
                            <button type="button" class="btn-link" wire:click="stop({{ $o->id }})">{{ $run->stop_requested ? 'Останавливается…' : 'Остановить' }}</button>
                        @else
                            @unless ($o->history_done_at) <button type="button" class="btn-link" wire:click="runNow({{ $o->id }}, 'sample')">Проба 100</button> @endunless
                            <button type="button" class="btn-link" wire:click="runNow({{ $o->id }})">Загрузить</button>
                        @endif
                        <button type="button" class="btn-link" wire:click="edit({{ $o->id }})">Настроить</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8! text-center text-zinc-600">Ничего не найдено</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $objects->links() }}

    @if ($current)
        <div class="fixed inset-0 z-50 flex justify-end bg-zinc-950/40" wire:click.self="$set('editing', null)" x-data @keydown.escape.window="$wire.set('editing', null)">
            <form wire:submit="save" role="dialog" aria-modal="true" aria-labelledby="edit-title" class="h-full w-full max-w-lg space-y-4 overflow-y-auto bg-white p-6 shadow-xl" x-trap.noscroll="true">
                <div><h2 id="edit-title" class="text-lg font-semibold break-all">{{ $current->name }}</h2><p class="hint">{{ $current->entity }}</p></div>
                <x-schedule-fields :type="$scheduleType" />
                @if ($current->byDate())
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div><label class="label" for="recentDays">Перезагружать последних дней</label><input class="field" id="recentDays" type="number" wire:model="recentDays">@error('recentDays') <p class="error" role="alert">{{ $message }}</p> @enderror</div>
                        <div><label class="label" for="historyFrom">История с даты</label><input class="field" id="historyFrom" type="date" wire:model="historyFrom">@error('historyFrom') <p class="error" role="alert">{{ $message }}</p> @enderror<p class="hint mt-1">Пусто: с {{ \Illuminate\Support\Carbon::parse(config('dalion.history_from'))->format('d.m.Y') }}</p></div>
                    </div>
                @endif
                @if ($current->kind === 'ref')
                    <div><label class="label" for="pageSize">Записей в одном запросе</label><input class="field" id="pageSize" type="number" wire:model="pageSize">@error('pageSize') <p class="error" role="alert">{{ $message }}</p> @enderror</div>
                @elseif ($current->kind === 'period')
                    <div><label class="label" for="sliceDays">Дней в одном запросе</label><input class="field" id="sliceDays" type="number" wire:model="sliceDays">@error('sliceDays') <p class="error" role="alert">{{ $message }}</p> @enderror<p class="hint mt-1">Уменьшите, если 1С не успевает ответить.</p></div>
                @endif
                <div class="flex flex-wrap justify-between gap-2 border-t border-zinc-200 pt-4">
                    <div>@if ($current->byDate()) <button type="button" class="btn" wire:click="runNow({{ $current->id }}, 'history')">Загрузить всю историю</button> @endif</div>
                    <div class="flex gap-2"><button type="button" class="btn" wire:click="$set('editing', null)">Отмена</button><button class="btn btn-main">Сохранить</button></div>
                </div>
            </form>
        </div>
    @endif
</div>
