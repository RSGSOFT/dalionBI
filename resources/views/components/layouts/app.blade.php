@php
    $groups = \App\Models\SyncObject::selectRaw('prefix, count(*) as total, sum(case when enabled then 1 else 0 end) as enabled_count')
        ->groupBy('prefix')->orderBy('prefix')->get()
        ->sortBy(fn ($g) => [array_search($g->prefix, ['Catalog', 'Document', 'AccumulationRegister', 'InformationRegister']) === false ? 9 : array_search($g->prefix, ['Catalog', 'Document', 'AccumulationRegister', 'InformationRegister']), $g->prefix]);
    $current = request()->route('prefix');
@endphp
<x-layouts.base :title="$title ?? 'Панель'">
    <div x-data="{ menu: false }" class="lg:flex">
        <header class="flex items-center justify-between border-b border-zinc-200 bg-white px-4 py-2 lg:hidden">
            <span class="font-semibold">DALION BI</span>
            <button type="button" class="btn" @click="menu = !menu" :aria-expanded="menu">Меню</button>
        </header>
        <aside :class="menu ? 'block' : 'hidden'" class="hidden w-full shrink-0 border-r border-zinc-200 bg-zinc-100/70 p-3 lg:sticky lg:top-0 lg:block lg:h-screen lg:w-64 lg:overflow-y-auto">
            <div class="mb-3 hidden items-center gap-2 px-2.5 pt-1 lg:flex">
                <span class="size-2.5 rounded-xs bg-brand"></span><span class="font-semibold">DALION BI</span>
            </div>
            <nav aria-label="Разделы" class="space-y-0.5">
                <a href="{{ route('overview') }}" @class(['nav', 'nav-on' => request()->routeIs('overview')])>Обзор</a>
                <p class="px-2.5 pt-4 pb-1 text-xs text-zinc-600">Объекты OData</p>
                @foreach ($groups as $g)
                    <a href="{{ route('objects', $g->prefix) }}" @class(['nav', 'nav-on' => $current === $g->prefix])>
                        <span class="truncate" title="{{ $g->prefix }}">{{ $g->prefix }}</span>
                        <span class="text-xs font-normal text-zinc-600 tabular-nums" title="Включено из всех">{{ $g->enabled_count }}/{{ $g->total }}</span>
                    </a>
                @endforeach
                <p class="px-2.5 pt-4 pb-1 text-xs text-zinc-600">Управление</p>
                @foreach (['schedule' => 'Расписание', 'runs' => 'Журнал загрузок', 'relations' => 'Связи', 'mcp-access' => 'MCP для Claude', 'settings' => 'Настройки'] as $route => $label)
                    <a href="{{ route($route) }}" @class(['nav', 'nav-on' => request()->routeIs($route)])>{{ $label }}</a>
                @endforeach
            </nav>
            <form method="post" action="{{ route('logout') }}" class="mt-4 border-t border-zinc-200 pt-3">
                @csrf
                <button class="nav w-full">Выйти</button>
            </form>
        </aside>
        <main class="min-w-0 flex-1 p-4 lg:p-6">
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>
