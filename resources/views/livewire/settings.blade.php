<div class="max-w-3xl space-y-5">
    <div><h1 class="text-xl font-semibold">Настройки</h1><p class="text-sm text-zinc-600">Значения берутся из файла .env и меняются там же.</p></div>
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
