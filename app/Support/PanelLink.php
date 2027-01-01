<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/** Links on shared screens (dashboards, reports): null when the signed-in user's role may not open the page. */
class PanelLink
{
    public static function to(string $route, mixed $parameters = []): ?string
    {
        $target = Route::getRoutes()->getByName($route);

        return $target && ! self::allowed($target) ? null : route($route, $parameters);
    }

    /** Same check for a ready-made panel URL (reminder lists are shared with e-mails, which have no signed-in user). */
    public static function filter(?string $url): ?string
    {
        return $url && self::allowed(Route::getRoutes()->match(Request::create($url))) ? $url : null;
    }

    private static function allowed(RoutingRoute $route): bool
    {
        $user = auth()->user();
        foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, 'permission:')) {
                $keys = explode(',', substr($middleware, strlen('permission:')));
                if (! $user || ! collect($keys)->contains(fn ($key) => $user->hasPermission($key))) {
                    return false;
                }
            }
        }

        return true;
    }
}
