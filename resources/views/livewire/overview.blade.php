<div class="max-w-5xl space-y-5" @if ($activeCount) wire:poll.5s @endif>
    <h1 class="text-xl font-semibold">Обзор</h1>
    @if (session('ok')) <p class="note note-ok" role="status">{{ session('ok') }}</p> @endif
    @if (session('bad')) <p class="note note-bad" role="alert">{{ session('bad') }}</p> @endif
    @unless ($schedulerAlive)
        <div class="note note-warn">
            <p class="font-medium">Планировщик не работает, поэтому загрузки не начнутся.</p>
            <p>Откройте консоль OSPanel в папке проекта и запустите <code class="font-mono">php artisan schedule:work</code>. {{ $seen ? 'Последний отклик: '.\Illuminate\Support\Carbon::parse($seen)->format('d.m.Y H:i').'.' : '' }}</p>
        </div>
    @endunless

    <dl class="panel grid grid-cols-2 divide-zinc-200 max-md:gap-y-3 max-md:py-3 md:grid-cols-4 md:divide-x">
        @foreach ([
            ['Включено объектов', $enabled.' из '.$total],
            ['Записей загружено сегодня', number_format($loadedToday, 0, ',', ' ')],
            ['В работе и в очереди', $activeCount],
            ['С ошибкой', $problemCount],
        ] as [$label, $value])
            <div class="px-4 md:py-3"><dt class="hint">{{ $label }}</dt><dd class="text-xl font-semibold tabular-nums">{{ $value }}</dd></div>
        @endforeach
    </dl>

    <section class="panel divide-y divide-zinc-200">
        @foreach ([
            ['Список объектов 1С', $refreshedAt ? 'Получен '.\Illuminate\Support\Carbon::parse($refreshedAt)->format('d.m.Y H:i').'.' : 'Ещё не получен. Начните с этого шага.', 'refreshObjects', 'Получить список', ! $refreshedAt],
            ['Пробная загрузка', 'По 100 последних записей каждого объекта, затем связанные с ними товары, склады, контрагенты.', 'sampleAll', 'Загрузить по 100', (bool) $refreshedAt && ! $enabled],
            ['Рекомендуемый набор', 'Включает '.count(config('dalion.recommended')).' объекта: товары, склады, чеки, продажи, закупки, остатки, цены.', 'enableRecommended', 'Включить набор', false],
        ] as [$title, $text, $action, $button, $main])
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                <div class="min-w-0 flex-1 basis-72"><h2 class="font-medium">{{ $title }}</h2><p class="text-sm text-zinc-600">{{ $text }}</p></div>
                <button type="button" @class(['btn', 'btn-main' => $main]) wire:click="{{ $action }}" wire:loading.attr="disabled" wire:target="{{ $action }}">
                    <span wire:loading.remove wire:target="{{ $action }}">{{ $button }}</span><span wire:loading wire:target="{{ $action }}">Подождите…</span>
                </button>
            </div>
        @endforeach
    </section>

    @if ($active->isNotEmpty())
        <section>
            <h2 class="mb-2 font-medium">Сейчас</h2>
            <div class="panel overflow-x-auto"><table class="table">
                <thead><tr><th>Объект</th><th>Загрузка</th><th>Состояние</th><th>Ход</th></tr></thead>
                <tbody>@foreach ($active as $run)
                    <tr wire:key="run-{{ $run->id }}"><td class="break-all">{{ $run->object->entity }}</td><td>{{ $run->modeLabel() }}</td><td><x-status :value="$run->status" /></td><td>{{ $run->progress }}</td></tr>
                @endforeach</tbody>
            </table></div>
        </section>
    @endif

    @if ($problems->isNotEmpty())
        <section>
            <h2 class="mb-2 font-medium">Требуют внимания</h2>
            <div class="panel overflow-x-auto"><table class="table">
                <thead><tr><th>Объект</th><th>Ошибка</th></tr></thead>
                <tbody>@foreach ($problems as $o)
                    <tr wire:key="p-{{ $o->id }}"><td class="break-all"><a class="underline underline-offset-2" href="{{ route('objects', ['prefix' => $o->prefix, 'q' => $o->name]) }}">{{ $o->entity }}</a></td><td class="break-words">{{ $o->last_error }}</td></tr>
                @endforeach</tbody>
            </table></div>
        </section>
    @endif
</div>
