<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

/** The panel opens only on this computer. From outside only routes/api.php answers; its routes check their own keys. */
class LocalOnly
{
    // A tunnel or proxy on this computer connects from 127.0.0.1; these headers show the visitor is remote.
    private const PROXY_HEADERS = ['Forwarded', 'X-Forwarded-For', 'X-Forwarded-Host', 'X-Real-IP', 'CF-Connecting-IP'];

    public function handle(Request $request, Closure $next)
    {
        if ($request->is('api/*')) {
            return $next($request);
        }

        $local = IpUtils::checkIp((string) $request->server('REMOTE_ADDR'), ['127.0.0.0/8', '::1']);
        foreach (self::PROXY_HEADERS as $header) {
            $local = $local && ! $request->headers->has($header);
        }
        abort_unless($local, 403);

        return $next($request);
    }
}
