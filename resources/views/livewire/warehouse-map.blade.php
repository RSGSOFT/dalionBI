@php
    $point = fn ($r, $a) => round($r * cos($a), 1).' '.round($r * sin($a), 1);
    $band = $ring + 29;
@endphp
<section class="panel" aria-labelledby="map-title"
    x-data="{
        active: null, pinned: false,
        nodes: @js(collect($nodes)->mapWithKeys(fn ($n) => [$n['id'] => ['label' => $n['label'], 'about' => $n['about'], 'rows' => $n['rowsText'], 'size' => $n['sizeText'], 'tables' => $n['tables']]])),
        links: @js(array_map(fn ($l) => [$l['from'], $l['to']], $links)),
        names(end) { return this.links.filter(l => l[end] === this.active).map(l => this.nodes[l[1 - end]].label).sort() },
        near(id) { return id === this.active || this.links.some(l => (l[0] === this.active && l[1] === id) || (l[1] === this.active && l[0] === id)) },
        show(id) { if (! this.pinned) this.active = id },
        pin(id) { this.pinned = ! (this.pinned && this.active === id); this.active = id },
        clear() { this.pinned = false; this.active = null },
    }" @keydown.escape="clear()">
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-zinc-200 px-4 py-3">
        <div><h2 id="map-title" class="font-medium">Карта хранилища</h2><p class="text-sm text-zinc-600">Круг: вид данных, размер круга: число записей. Линии: связи. Наведите или нажмите, чтобы увидеть связи.</p></div>
        <div class="flex items-center gap-2"><span class="hint">на {{ \Illuminate\Support\Carbon::parse($at)->format('d.m.Y H:i') }}</span><button type="button" class="btn-link" wire:click="refreshStats" wire:loading.attr="disabled">Обновить</button></div>
    </div>
    <dl class="grid grid-cols-2 gap-x-4 gap-y-3 border-b border-zinc-200 px-4 py-3 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($totals as $label => $value) <div><dt class="text-xs font-medium text-zinc-600">{{ $label }}</dt><dd class="text-xl font-semibold">{{ $value }}</dd></div> @endforeach
    </dl>
    <div class="grid xl:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="overflow-x-auto p-2">
            <svg viewBox="-540 -500 1080 1000" class="mx-auto block w-full max-w-4xl min-w-160 select-none" role="group" aria-label="Карта хранилища: {{ count($nodes) }} видов данных и {{ count($links) }} связей" @click.self="clear()">
                <g fill="none" class="pointer-events-none">
                    @foreach ($links as $l)
                        <path d="{{ $l['d'] }}" class="map-link {{ $l['live'] ? 'stroke-bordeaux' : 'stroke-zinc-400' }}" :class="active && (active === '{{ $l['from'] }}' || active === '{{ $l['to'] }}' ? 'map-link-on' : 'map-link-off')"/>
                    @endforeach
                </g>
                @foreach ($arcs as $i => $arc)
                    @php
                        $middle = ($arc['from'] + $arc['to']) / 2;
                        $below = sin($middle) > 0.15; // text on the lower half runs the other way, so it is never upside down
                        [$a, $b] = $below ? [$arc['to'], $arc['from']] : [$arc['from'], $arc['to']];
                        $large = $arc['to'] - $arc['from'] > M_PI ? 1 : 0;
                    @endphp
                    <path d="M{{ $point($band, $arc['from']) }}A{{ $band }} {{ $band }} 0 {{ $large }} 1 {{ $point($band, $arc['to']) }}" fill="none" stroke-width="20" class="{{ $arc['filled'] ? 'stroke-bordeaux' : 'stroke-zinc-500' }}"/>
                    <path id="arc-{{ $i }}" d="M{{ $point($band + ($below ? 4.5 : -4.5), $a) }}A{{ $band + ($below ? 4.5 : -4.5) }} {{ $band + ($below ? 4.5 : -4.5) }} 0 {{ $large }} {{ $below ? 0 : 1 }} {{ $point($band + ($below ? 4.5 : -4.5), $b) }}" fill="none"/>
                    <text class="fill-white text-[13px] font-medium" text-anchor="middle"><textPath href="#arc-{{ $i }}" startOffset="50%">{{ $arc['label'] }}</textPath></text>
                @endforeach
                @foreach (collect($nodes)->sortByDesc('r') as $n)
                    @php
                        $left = cos($n['angle']) < 0;
                        $degrees = round(rad2deg($n['angle']) + ($left ? 180 : 0), 2);
                    @endphp
                    <g wire:key="{{ $n['id'] }}" tabindex="0" role="button" aria-label="{{ $n['label'] }}: {{ $n['rowsText'] }} записей" class="map-node" :class="active && ! near('{{ $n['id'] }}') && 'map-node-off'"
                        @mouseenter="show('{{ $n['id'] }}')" @mouseleave="pinned || (active = null)" @focus="show('{{ $n['id'] }}')" @blur="pinned || (active = null)" @click="pin('{{ $n['id'] }}')" @keydown.enter.prevent="pin('{{ $n['id'] }}')">
                        <line x1="{{ $n['x'] * 0.93 }}" y1="{{ $n['y'] * 0.93 }}" x2="{{ $n['x'] * 1.75 }}" y2="{{ $n['y'] * 1.75 }}" stroke="transparent" stroke-width="22"/>
                        <circle cx="{{ $n['x'] }}" cy="{{ $n['y'] }}" r="{{ $n['r'] }}" stroke-width="2" class="stroke-white {{ $n['rows'] ? 'fill-bordeaux' : 'fill-zinc-400' }}"/>
                        <text transform="rotate({{ $degrees }}) translate({{ $left ? -($ring + 45) : $ring + 45 }} 4)" text-anchor="{{ $left ? 'end' : 'start' }}" class="text-[12.5px] {{ $n['rows'] ? 'fill-zinc-900' : 'fill-zinc-500' }}">{{ \Illuminate\Support\Str::limit($n['label'], 27, '…') }}</text>
                    </g>
                @endforeach
            </svg>
            <p class="flex flex-wrap justify-center gap-x-5 gap-y-1 pb-2 text-xs text-zinc-600"><span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-bordeaux"></span>Есть данные</span><span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-zinc-400"></span>Пока пусто</span></p>
        </div>
        <div class="border-zinc-200 p-4 max-xl:border-t xl:border-l">
            <div x-show="active" x-cloak aria-live="polite" class="space-y-3">
                <div class="flex items-start justify-between gap-2"><h3 class="font-medium" x-text="nodes[active]?.label"></h3><button type="button" class="btn-link" x-show="pinned" @click="clear()">Закрыть</button></div>
                <p class="text-sm text-zinc-600" x-text="nodes[active]?.about"></p>
                <dl class="grid grid-cols-3 gap-2 text-sm">
                    <div><dt class="hint">Записей</dt><dd class="font-semibold" x-text="nodes[active]?.rows"></dd></div>
                    <div><dt class="hint">Таблиц</dt><dd class="font-semibold" x-text="nodes[active]?.tables"></dd></div>
                    <div><dt class="hint">Объём</dt><dd class="font-semibold" x-text="nodes[active]?.size ?? '–'"></dd></div>
                </dl>
                <div x-show="names(0).length"><p class="hint">Использует</p><p class="text-sm" x-text="names(0).join(', ')"></p></div>
                <div x-show="names(1).length"><p class="hint">Используется в</p><p class="text-sm" x-text="names(1).join(', ')"></p></div>
            </div>
            <div x-show="! active" class="space-y-3">
                <h3 class="font-medium">Самые большие таблицы</h3>
                @forelse ($top as $t)
                    <div>
                        <div class="flex items-baseline justify-between gap-2 text-sm"><span class="min-w-0 truncate" title="{{ $t['table'] }}">{{ $t['label'] }}</span><span class="shrink-0 tabular-nums">{{ $t['rowsText'] }}</span></div>
                        <div class="mt-1 h-1.5 rounded-r bg-bordeaux" style="width: {{ max(1, round($t['rows'] / $top->first()['rows'] * 100, 1)) }}%"></div>
                    </div>
                @empty <p class="text-sm text-zinc-600">Данных ещё нет. Начните с полной загрузки.</p> @endforelse
            </div>
        </div>
    </div>
    <details class="border-t border-zinc-200" wire:ignore.self>
        <summary class="cursor-pointer px-4 py-3 text-sm font-medium text-zinc-700">Все таблицы списком</summary>
        <div class="max-h-96 overflow-auto border-t border-zinc-200"><table class="table">
            <thead><tr><th>Данные</th><th>Таблица</th><th class="num">Записей</th><th class="num">Объём</th></tr></thead>
            <tbody>@foreach ($tables as $t) <tr><td>{{ $t['label'] }}</td><td class="font-mono text-xs">{{ $t['table'] }}</td><td class="num">{{ $t['rowsText'] }}</td><td class="num">{{ $t['sizeText'] ?? '–' }}</td></tr> @endforeach</tbody>
        </table></div>
    </details>
</section>
