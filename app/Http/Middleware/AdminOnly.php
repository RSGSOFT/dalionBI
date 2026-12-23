<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** The administrator lives in .env; changing the login or password there ends open sessions. */
class AdminOnly
{
    public static function fingerprint(): string
    {
        return hash_hmac('sha256', config('dalion.admin.login')."\0".config('dalion.admin.password'), config('app.key'));
    }

    public function handle(Request $request, Closure $next)
    {
        $saved = (string) $request->session()->get('admin');
        if (config('dalion.admin.password') === '' || ! hash_equals(self::fingerprint(), $saved)) {
            return redirect()->guest(route('login'));
        }

        return $next($request);
    }
}
