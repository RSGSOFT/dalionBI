<x-layouts.base title="Вход">
    <main class="flex min-h-screen items-center justify-center p-4">
        <form method="post" action="{{ route('login') }}" class="panel w-full max-w-sm space-y-4 p-6">
            @csrf
            <h1 class="flex items-center gap-2 text-lg font-semibold"><span class="grid size-7 place-items-center rounded-md bg-bordeaux text-sm font-bold text-white" aria-hidden="true">D</span>DALION BI</h1>
            @unless ($ready)
                <p class="note note-warn">Заполните ADMIN_LOGIN и ADMIN_PASSWORD в файле .env, затем обновите страницу.</p>
            @endunless
            <div>
                <label class="label" for="login">Логин</label>
                <input class="field" id="login" name="login" value="{{ old('login') }}" autocomplete="username" autofocus required>
                @error('login') <p class="error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="password">Пароль</label>
                <input class="field" id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn-main w-full">Войти</button>
        </form>
    </main>
</x-layouts.base>
