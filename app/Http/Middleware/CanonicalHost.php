<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * One address per public page: the "other" host (with/without www), /index.php/… and a trailing slash
 * go to the address in APP_URL with a single 301.
 *
 * Screens behind a login, webhooks and background calls keep answering on both hosts: the installed
 * Android app opens the bare domain, and a login cookie belongs to one host only.
 */
class CanonicalHost
{
    public const BOTH_HOSTS = ['admin', 'admin/*', 'app', 'app/*', 'driver', 'driver/*', 'account', 'account/*', 'open', 'login', 'login/*', 'logout',
        'register', 'register/*', 'forgot-password', 'reset-password/*', 'locale/*', 'suggest/*', 'webhooks/*', 'up', 'storage/*'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe()) {
            return $next($request);
        }

        $root = $request->getSchemeAndHttpHost();
        $main = rtrim((string) config('app.url'), '/');
        $host = strtolower($request->getHost());
        $mainHost = strtolower((string) parse_url($main, PHP_URL_HOST));
        if (($host === 'www.'.$mainHost || 'www.'.$host === $mainHost) && ! $request->is(...self::BOTH_HOSTS)) {
            $root = $main;
        }

        // getPathInfo() is the address without a sub-folder install and without /index.php.
        $uri = $request->getRequestUri();
        $query = strstr($uri, '?') ?: '';
        $target = $root.$request->getBasePath().'/'.trim($request->getPathInfo(), '/').$query;

        return $target === $request->getSchemeAndHttpHost().$uri ? $next($request) : redirect()->away($target, 301);
    }
}
