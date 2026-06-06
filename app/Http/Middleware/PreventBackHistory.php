<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventBackHistory
{
    /**
     * Set cache-control headers so browsers never cache authenticated pages
     * in the bfcache (Back/Forward cache). This prevents pressing the browser
     * back button from displaying a previously visited page after logout.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only for logged-in users: keeps login / guest responses cache-friendly for Set-Cookie
        if (! $request->user()) {
            return $response;
        }

        // `withHeaders()` is a Laravel helper; for Symfony streamed responses we need
        // to update the header bag directly.
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
