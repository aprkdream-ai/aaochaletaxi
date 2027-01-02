<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');

        // Private areas, customer links and their PDFs never belong in search results.
        if ($request->is('admin', 'admin/*', 'app', 'app/*', 'driver', 'driver/*', 'account', 'account/*', 'open', 'login*', 'register*', 'forgot-password', 'reset-password/*', 'b/*', 'cabs/requests/*', 'cabs/go/*', 'locale/*', 'suggest/*', 'up')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
