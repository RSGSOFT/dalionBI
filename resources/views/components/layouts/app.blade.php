@php
    $labels = ['Catalog' => 'Справочники', 'Document' => 'Документы', 'AccumulationRegister' => 'Регистры накопления', 'InformationRegister' => 'Регистры сведений'];
    $order = array_flip(array_keys($labels));
    $groups = \App\Models\SyncObject::selectRaw('prefix, count(*) as total, sum(case when enabled then 1 else 0 end) as enabled_count')
        ->groupBy('prefix')->get()->sortBy(fn ($g) => [$order[$g->prefix] ?? 9, $g->prefix]);
    $failed = \App\Models\SyncObject::where('enabled', true)->where('last_status', 'failed')->count();
    $seen = \App\Models\AppSetting::get('scheduler_seen_at');
    $alive = $seen && now()->diffInMinutes($seen, true) < 5;
    $current = request()->route('prefix');
    $menu = [
        'Работа' => ['overview' => 'Обзор', 'monitoring' => 'Мониторинг', 'runs' => 'Журнал загрузок', 'schedule' => 'Расписание'],
        'Данные' => ['relations' => 'Связи'],
        'Система' => ['mcp-access' => 'MCP для Claude', 'settings' => 'Настройки'],
    ];
    $section = $current ? 'Данные' : collect($menu)->search(fn ($items) => isset($items[request()->route()?->getName()]));
@endphp
<x-layouts.base :title="$title ?? 'Панель'">
    <a href="#content" class="btn sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50">К содержимому</a>
    <div x-data="{ menu: false }" @keydown.escape.window="menu = false" class="lg:pl-60">
        <div x-show="menu" x-cloak @click="menu = false" class="fixed inset-0 z-30 bg-zinc-950/50 lg:hidden"></div>
        <aside :class="menu && 'max-lg:visible! max-lg:translate-x-0!'" class="fixed inset-y-0 left-0 z-40 flex w-60 flex-col bg-zinc-900 text-zinc-300 transition-transform max-lg:invisible max-lg:-translate-x-full">
            <a href="{{ route('overview') }}" class="flex h-14 shrink-0 items-center gap-2.5 border-b border-white/10 px-4 text-white">
                <span class="grid size-7 place-items-center rounded-md bg-brand text-sm font-bold" aria-hidden="true">D</span>
                <span class="leading-tight"><span class="block text-sm font-semibold">DALION BI</span><span class="block text-xs text-zinc-400">Хранилище данных 1С</span></span>
            </a>
            <nav aria-label="Разделы" class="flex-1 space-y-5 overflow-y-auto px-2 py-4">
                @foreach ($menu as $heading => $items)
                    <div class="space-y-0.5">
                        <p class="px-2.5 pb-1 text-xs font-medium text-zinc-400">{{ $heading }}</p>
                        @if ($heading === 'Данные')
                            <div x-data="{ open: @js((bool) $current) }">
                                <button type="button" class="nav w-full" @click="open = !open" :aria-expanded="open">
                                    <x-icon name="data" /><span class="flex-1 text-left">Объекты 1С</span>
                                    <span class="transition-transform" :class="open && 'rotate-90'"><x-icon name="chevron" class="size-3.5" /></span>
                                </button>
                                <div x-show="open" x-cloak class="mt-0.5 ml-4.5 space-y-0.5 border-l border-white/10 pl-2">
                                    @foreach ($groups as $g)
                                        <a href="{{ route('objects', $g->prefix) }}" @if ($current === $g->prefix) aria-current="page" @endif @class(['nav', 'nav-on' => $current === $g->prefix])>
                                            <span class="flex-1 truncate" title="{{ $g->prefix }}">{{ $labels[$g->prefix] ?? $g->prefix }}</span>
                                            <span class="text-xs text-zinc-400 tabular-nums" title="Включено из всех">{{ $g->enabled_count }}/{{ $g->total }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        @foreach ($items as $route => $label)
                            <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif @class(['nav', 'nav-on' => request()->routeIs($route)])>
                                <x-icon :name="$route" /><span class="flex-1 truncate">{{ $label }}</span>
                                @if ($route === 'monitoring' && $failed) <span class="rounded-full bg-red-600 px-1.5 text-xs font-medium text-white tabular-nums" title="Объектов с ошибкой">{{ $failed }}</span> @endif
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </nav>
        </aside>

        <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-zinc-200 bg-white px-4 lg:px-6">
            <button type="button" class="btn px-2! lg:hidden" @click="menu = true" :aria-expanded="menu" aria-label="Открыть меню"><x-icon name="menu" /></button>
            <p class="min-w-0 flex-1 truncate text-sm text-zinc-600">@if ($section) <span class="max-sm:hidden">{{ $section }} <span class="px-1 text-zinc-400" aria-hidden="true">/</span></span> @endif<span class="font-medium text-zinc-900">{{ $current ? ($labels[$current] ?? $current) : ($title ?? '') }}</span></p>
            <a href="{{ route('monitoring') }}" class="flex items-center gap-2 rounded-md px-2 py-1 text-sm text-zinc-700 hover:bg-zinc-100 focus-visible:outline-2 focus-visible:outline-zinc-500">
                <span class="size-2 rounded-full {{ $alive ? 'bg-emerald-600' : 'bg-red-600' }}" aria-hidden="true"></span><span class="max-sm:sr-only">{{ $alive ? 'Планировщик работает' : 'Планировщик не работает' }}</span>
            </a>
            <form method="post" action="{{ route('logout') }}" class="flex items-center gap-2 border-l border-zinc-200 pl-3">
                @csrf
                <span class="text-sm text-zinc-600 max-md:hidden">{{ config('dalion.admin.login') }}</span>
                <button class="btn-link flex items-center gap-1.5"><x-icon name="logout" />Выйти</button>
            </form>
        </header>
        <main id="content" class="mx-auto max-w-screen-2xl p-4 lg:p-6">
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>
