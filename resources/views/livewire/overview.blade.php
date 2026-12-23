<div class="space-y-5" @if ($activeCount) wire:poll.5s @endif>
    <h1 class="text-xl font-semibold">Обзор</h1>
    @if (session('ok')) <p class="note note-ok" role="status">{{ session('ok') }}</p> @endif
    @if (session('bad')) <p class="note note-bad" role="alert">{{ session('bad') }}</p> @endif
    @unless ($schedulerAlive)
        <div class="note note-warn">
            <p class="font-medium">Планировщик не работает, поэтому загрузки не начнутся.</p>
            <p>Откройте консоль OSPanel в папке проекта и запустите <code class="font-mono">php artisan schedule:work</code>. {{ $seen ? 'Последний отклик: '.\Illuminate\Support\Carbon::parse($seen)->format('d.m.Y H:i').'.' : '' }}</p>
        </div>
    @endunless

    <x-stats :items="[
        'Включено данных' => $enabled.' из '.$total,
        'Записей загружено сегодня' => number_format($loadedToday, 0, ',', ' '),
        'В работе и в очереди' => $activeCount,
        'С ошибкой' => [$problemCount, $problemCount ? 'bad' : null],
    ]" />

    @if ($missing)
        <section class="panel flex flex-wrap items-center justify-between gap-3 px-4 py-3">
            <div class="min-w-0 flex-1 basis-72">
                <h2 class="font-medium">Данные для отчётов загружены не полностью</h2>
                <p class="text-sm text-zinc-600">Осталось загрузить: {{ $missing }} из {{ count(\App\Models\SyncObject::reportObjects()) }}. Загрузятся все товары, склады и поставщики, а продажи, чеки, закупки и цены с {{ \App\Models\SyncObject::defaultHistoryFrom()->format('d.m.Y') }}. Первая загрузка может быть долгой и нагружает 1С, лучше запускать её вечером.</p>
            </div>
            <button type="button" class="btn btn-main" wire:click="loadForReports" wire:loading.attr="disabled" wire:target="loadForReports">
                <span wire:loading.remove wire:target="loadForReports">Загрузить полностью</span><span wire:loading wire:target="loadForReports">Подождите…</span>
            </button>
        </section>
    @endif

    @if ($active->isNotEmpty())
        <section>
            <h2 class="mb-2 font-medium">Сейчас</h2>
            <div class="panel overflow-x-auto"><table class="table">
                <thead><tr><th>Данные</th><th>Загрузка</th><th>Состояние</th><th>Ход</th></tr></thead>
                <tbody>@foreach ($active as $run)
                    <tr wire:key="run-{{ $run->id }}"><td class="break-all">{{ $run->object->label() }}</td><td>{{ $run->modeLabel() }}</td><td><x-status :value="$run->status" /></td><td>{{ $run->progress }}</td></tr>
                @endforeach</tbody>
            </table></div>
        </section>
    @endif

    @if ($problems->isNotEmpty())
        <section>
            <h2 class="mb-2 font-medium">Требуют внимания</h2>
            <div class="panel overflow-x-auto"><table class="table">
                <thead><tr><th>Данные</th><th>Ошибка</th></tr></thead>
                <tbody>@foreach ($problems as $o)
                    <tr wire:key="p-{{ $o->id }}"><td class="break-all"><a class="underline underline-offset-2" href="{{ route('objects', ['topic' => $o->topic(), 'q' => $o->label()]) }}">{{ $o->label() }}</a></td><td class="break-words">{{ $o->last_error }}</td></tr>
                @endforeach</tbody>
            </table></div>
        </section>
    @endif

    <livewire:warehouse-map />
</div>
