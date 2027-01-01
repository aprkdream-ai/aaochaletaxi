<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Visitors inside the public live demo can open every page, but nothing they submit is saved or sent. */
class DemoReadOnly
{
    public const SESSION_KEY = 'demo_mode';

    /** Harmless POSTs that make the demo useful (fare calculation) or end it. */
    private const ALLOWED = ['logout', 'demo.start', 'operator.bookings.preview', 'contact.store', 'enquiry.store'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->session()->get(self::SESSION_KEY) || $request->isMethodSafe() || $request->routeIs(self::ALLOWED)) {
            return $next($request);
        }

        $message = __('This is a live demo, so changes are not saved. Start your free trial to use it with your own data.');

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'demo' => true], 403)
            : back()->with('info', $message);
    }
}
