<div class="max-w-5xl space-y-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-xl font-semibold">Связи</h1><p class="text-sm text-zinc-600">{{ $at ? 'Проверено '.\Illuminate\Support\Carbon::parse($at)->format('d.m.Y H:i').": связей с данными {$filled} из {$total}, неполных {$broken}." : "Всего связей: {$total}. Проверки ещё не было." }}</p></div>
        <div class="flex gap-2">
            <button type="button" class="btn" wire:click="fetchMissing">Догрузить недостающие</button>
            <button type="button" class="btn btn-main" wire:click="check" wire:loading.attr="disabled" wire:target="check"><span wire:loading.remove wire:target="check">Проверить</span><span wire:loading wire:target="check">Проверяю…</span></button>
        </div>
    </div>
    <div aria-live="polite">@if ($message) <p class="note note-ok">{{ $message }}</p> @endif</div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="size-4 accent-brand" wire:model.live="onlyBroken">Только неполные</label>
    <div class="panel overflow-x-auto"><table class="table">
        <thead><tr><th>Таблица</th><th>Колонка</th><th>Ссылается на</th><th class="num">Заполнено</th><th class="num">Не найдено</th></tr></thead>
        <tbody>@forelse ($rows as $r)
            <tr><td class="break-all">{{ $r['table'] }}</td><td class="break-all">{{ $r['column'] }}</td><td class="break-all">{{ $r['target'] }}</td><td class="num">{{ number_format($r['filled'], 0, ',', ' ') }}</td><td class="num {{ $r['broken'] ? 'text-red-700' : '' }}">{{ number_format($r['broken'], 0, ',', ' ') }}</td></tr>
        @empty <tr><td colspan="5" class="py-8! text-center text-zinc-600">{{ $at ? 'Все заполненные ссылки найдены' : 'Нажмите «Проверить»' }}</td></tr> @endforelse</tbody>
    </table></div>
</div>
