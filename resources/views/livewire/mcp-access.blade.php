<div class="max-w-4xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0 flex-1 basis-80"><h1 class="text-xl font-semibold">MCP для Claude</h1><p class="text-sm text-zinc-600">Claude читает данные хранилища и строит аналитику. К загрузкам, расписанию и настройкам доступа у него нет.</p></div>
        <button type="button" @class(['btn', 'btn-main' => ! $on]) wire:click="toggleServer">{{ $on ? 'Выключить MCP' : 'Включить MCP' }}</button>
    </div>
    <p class="note {{ $on ? 'note-ok' : 'note-warn' }}" role="status">{{ $on ? 'MCP включён.' : 'MCP выключен: Claude не получит данных.' }}</p>

    <section>
        <h2 class="mb-2 font-medium">Инструменты</h2>
        <div class="panel divide-y divide-zinc-200">
            @foreach ($tools as $key => $tool)
                <label wire:key="t-{{ $key }}" class="flex items-start gap-3 px-4 py-2.5">
                    <input type="checkbox" class="mt-0.5 size-4 accent-brand" @checked($tool['on']) wire:click="toggleTool('{{ $key }}')">
                    <span><span class="font-medium">{{ $tool['title'] }}</span> <code class="font-mono text-xs text-zinc-600">{{ $key }}</code><span class="block text-sm text-zinc-600">{{ $tool['text'] }}</span></span>
                </label>
            @endforeach
        </div>
    </section>

    <section class="space-y-2">
        <h2 class="font-medium">Claude Desktop на этом компьютере</h2>
        <p class="text-sm text-zinc-600">Добавьте в файл claude_desktop_config.json и перезапустите Claude. Ключ не нужен. Проверьте путь к php.exe.</p>
        <code class="code">{{ $desktop }}</code>
    </section>

    <section class="space-y-3">
        <div><h2 class="font-medium">Доступ по сети</h2><p class="text-sm text-zinc-600">Для Claude Code и других клиентов. Адрес: <code class="font-mono break-all">{{ $url }}</code>, заголовок <code class="font-mono">Authorization: Bearer КЛЮЧ</code>.</p></div>
        <form wire:submit="create" class="flex flex-wrap items-start gap-2">
            <div><input class="field w-64!" wire:model="name" placeholder="Название, например: Ноутбук" aria-label="Название ключа">@error('name') <p class="error" role="alert">{{ $message }}</p> @enderror</div>
            <button class="btn">Создать ключ</button>
        </form>
        @if ($newToken)
            <div class="note note-ok" role="status"><p>Скопируйте ключ сейчас. Второй раз он не показывается.</p><code class="font-mono break-all select-all">{{ $newToken }}</code></div>
        @endif
        @if ($tokens->isNotEmpty())
            <div class="panel overflow-x-auto"><table class="table">
                <thead><tr><th>Название</th><th>Ключ</th><th>Последнее обращение</th><th></th></tr></thead>
                <tbody>@foreach ($tokens as $t)
                    <tr wire:key="k-{{ $t->id }}"><td>{{ $t->name }}</td><td class="font-mono text-xs">{{ $t->hint }}</td><td>{{ $t->last_used_at ? \Illuminate\Support\Carbon::parse($t->last_used_at)->format('d.m.Y H:i') : 'не было' }}</td><td class="text-right"><button type="button" class="btn-link text-red-700!" wire:click="revoke({{ $t->id }})" wire:confirm="Отозвать ключ «{{ $t->name }}»? Клиент с этим ключом потеряет доступ.">Отозвать</button></td></tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </section>

    <section>
        <h2 class="mb-2 font-medium">Последние обращения</h2>
        <div class="panel overflow-x-auto"><table class="table">
            <thead><tr><th>Время</th><th>Клиент</th><th>Инструмент</th><th>Запрос</th><th class="num">Строк</th><th class="num">мс</th></tr></thead>
            <tbody>@forelse ($calls as $c)
                <tr wire:key="c-{{ $c->id }}"><td class="whitespace-nowrap tabular-nums">{{ \Illuminate\Support\Carbon::parse($c->created_at)->format('d.m H:i:s') }}</td><td>{{ $c->client }}</td><td class="font-mono text-xs">{{ $c->tool }}</td><td class="min-w-56 text-xs break-all">{{ \Illuminate\Support\Str::limit($c->arguments, 200) }}@if ($c->error)<div class="text-red-700">{{ $c->error }}</div>@endif</td><td class="num">{{ $c->rows ?? '–' }}</td><td class="num">{{ $c->duration_ms }}</td></tr>
            @empty <tr><td colspan="6" class="py-8! text-center text-zinc-600">Обращений ещё не было</td></tr> @endforelse</tbody>
        </table></div>
    </section>
</div>
