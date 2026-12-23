<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AdminOnly;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AuthController
{
    public function show()
    {
        return view('auth.login', ['ready' => config('dalion.admin.login') !== '' && config('dalion.admin.password') !== '']);
    }

    public function login(Request $request)
    {
        $data = $request->validate(
            ['login' => 'required|string|max:200', 'password' => 'required|string|max:200'],
            ['required' => 'Заполните это поле.'],
        );

        $key = 'login:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['login' => 'Слишком много попыток. Повторите через '.RateLimiter::availableIn($key).' с.'])->onlyInput('login');
        }

        $login = hash_equals(config('dalion.admin.login'), $data['login']);
        $password = hash_equals(config('dalion.admin.password'), $data['password']);
        if (config('dalion.admin.password') === '' || ! $login || ! $password) {
            RateLimiter::hit($key, 60);

            return back()->withErrors(['login' => 'Неверный логин или пароль.'])->onlyInput('login');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('admin', AdminOnly::fingerprint());

        return redirect()->intended(route('overview'));
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
