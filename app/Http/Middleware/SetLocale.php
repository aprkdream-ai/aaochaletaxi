<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Language: ?lang=hi|en (shareable, crawlable URL) → session → remembered cookie → browser language → English.
 */
class SetLocale
{
    public const SUPPORTED = ['en' => 'English', 'hi' => 'हिन्दी'];

    public const COOKIE = 'lang';

    public function handle(Request $request, Closure $next): Response
    {
        $query = $request->isMethod('GET') ? $request->query('lang') : null;
        if (self::supported($query)) {
            self::remember($request, $query);
        }

        self::apply($request, $request->session()->get('locale'));

        return $next($request);
    }

    /** Also used for "page not found", which runs without a session so that bots cost no database work. */
    public static function apply(Request $request, mixed $preferred = null): void
    {
        $locale = collect([$preferred, $request->cookie(self::COOKIE)])->first(fn ($l) => self::supported($l))
            ?? (str_starts_with(strtolower((string) $request->header('Accept-Language')), 'hi') ? 'hi' : null);

        if ($locale !== null) {
            app()->setLocale($locale);
        }
    }

    public static function supported(mixed $locale): bool
    {
        return is_string($locale) && array_key_exists($locale, self::SUPPORTED);
    }

    public static function remember(Request $request, string $locale): void
    {
        $request->session()->put('locale', $locale);
        Cookie::queue(self::COOKIE, $locale, 60 * 24 * 365);
    }
}
