<div class="max-w-5xl space-y-5">
    <div><h1 class="text-xl font-semibold">Расписание</h1><p class="text-sm text-zinc-600">Общее время для группы. Отдельный объект настраивается на странице своей группы.</p></div>
    <div aria-live="polite">@if ($message) <p class="note note-ok">{{ $message }}</p> @endif</div>
    <div class="panel divide-y divide-zinc-200">
        @foreach ($groups as $prefix => $g)
            <section wire:key="g-{{ $prefix }}" class="px-4 py-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0 flex-1 basis-64">
                        <h2 class="font-medium break-all">{{ $prefix }} <span class="font-normal text-zinc-600">включено {{ $g['enabled'] }} из {{ $g['total'] }}</span></h2>
                        <p class="text-sm text-zinc-600">{{ $g['schedules']->map(fn ($n, $label) => "{$label}: {$n}")->implode(' · ') ?: 'Нет включённых объектов' }}</p>
                    </div>
                    @if ($group !== $prefix) <button type="button" class="btn" wire:click="open('{{ $prefix }}')">Изменить для группы</button> @endif
                </div>
                @if ($group === $prefix)
                    <form wire:submit="save" class="mt-3 max-w-md space-y-3 border-t border-zinc-200 pt-3">
                        <x-schedule-fields :type="$scheduleType" />
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="size-4 accent-brand" wire:model.live="onlyEnabled">Только включённые объекты</label>
                        <div class="flex gap-2"><button class="btn btn-main">Применить к {{ $onlyEnabled ? $g['enabled'] : $g['total'] }} объектам</button><button type="button" class="btn" wire:click="$set('group', null)">Отмена</button></div>
                    </form>
                @endif
            </section>
        @endforeach
    </div>
    <section>
        <h2 class="mb-2 font-medium">Ближайшие загрузки</h2>
        <div class="panel overflow-x-auto"><table class="table">
            <thead><tr><th>Время</th><th>Объект</th><th>Расписание</th></tr></thead>
            <tbody>@forelse ($upcoming as $o)
                <tr wire:key="u-{{ $o->id }}"><td class="whitespace-nowrap tabular-nums">{{ $o->next_run_at->format('d.m.Y H:i') }}</td><td class="break-all">{{ $o->entity }}</td><td>{{ $o->scheduleLabel() }}</td></tr>
            @empty <tr><td colspan="3" class="py-8! text-center text-zinc-600">Включите объекты, и здесь появится план</td></tr> @endforelse</tbody>
        </table></div>
    </section>
</div>
