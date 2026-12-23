<div class="max-w-3xl space-y-5">
    <h1 class="text-xl font-semibold">Настройки</h1>
    <section class="panel space-y-4 p-4" @if ($reloading) wire:poll.10s @endif>
        <div><h2 class="font-medium">История данных</h2><p class="text-sm text-zinc-600">С какой даты загружать продажи, чеки, закупки, цены и документы. Товары, склады и остатки от даты не зависят.</p></div>
        <form wire:submit="saveDate" class="flex flex-wrap items-end gap-2">
            <div><label class="label" for="historyFrom">Загружать начиная с</label><input class="field w-48!" id="historyFrom" type="date" min="2000-01-01" max="{{ today()->toDateString() }}" wire:model="historyFrom"></div>
            <button class="btn btn-main">Сохранить</button>
            <button type="button" class="btn" wire:click="reload" wire:confirm="Заново загрузить из 1С всю историю с этой даты? Данные заменяются месяц за месяцем. Это может занять несколько часов и нагружает 1С." @disabled(! $datedCount)>Перезагрузить данные</button>
        </form>
        @error('historyFrom') <p class="error" role="alert">{{ $message }}</p> @enderror
        <div aria-live="polite">@if ($saved) <p class="note note-ok">{{ $saved }}</p> @endif</div>
        @if ($reloading) <p class="text-sm">Сейчас загружается история, осталось видов данных: {{ $reloading }}. <a class="underline underline-offset-2" href="{{ route('monitoring') }}">Открыть мониторинг</a></p> @endif
        <p class="hint">Перезагрузка идёт по месяцам: система получает данные из 1С, удаляет старые за этот период и записывает новые. Если 1С не ответит, старые данные останутся. Записи раньше этой даты не удаляются.</p>
        @if ($ownDates->isNotEmpty()) <p class="hint">Своя дата задана отдельно и здесь не меняется: {{ $ownDates->map(fn ($o) => $o->label().' (с '.$o->history_from->format('d.m.Y').')')->implode(', ') }}.</p> @endif
    </section>
    <div><h2 class="font-medium">Подключение</h2><p class="text-sm text-zinc-600">Эти значения меняются в файле .env.</p></div>
    @if ($insecure) <p class="note note-warn">Адрес 1С внешний и без HTTPS: логин, пароль и данные идут по сети открыто. Используйте HTTPS или VPN.</p> @endif
    <dl class="panel divide-y divide-zinc-200 text-sm">
        @foreach ($rows as $label => $value)
            <div class="flex flex-wrap gap-x-4 px-4 py-2.5"><dt class="w-44 text-zinc-600">{{ $label }}</dt><dd class="min-w-0 flex-1 break-all">{{ $value }}</dd></div>
        @endforeach
    </dl>
    <button type="button" class="btn btn-main" wire:click="test" wire:loading.attr="disabled"><span wire:loading.remove wire:target="test">Проверить подключение</span><span wire:loading wire:target="test">Проверяю…</span></button>
    <div aria-live="polite">
        @if ($ok) <p class="note note-ok">{{ $ok }}</p> @endif
        @if ($bad) <p class="note note-bad">{{ $bad }}</p> @endif
    </div>
</div>
