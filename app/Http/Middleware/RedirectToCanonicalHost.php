<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToCanonicalHost
{
    /**
     * Only normalize loopback host aliases (127.0.0.1 vs localhost vs ::1).
     * Browsers scope cookies per host; mixing these drops the session.
     *
     * We do NOT redirect every request to APP_URL — that breaks Valet/Herd
     * (.test), LAN IPs, and Docker hostnames when APP_URL still says localhost.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $canonical = rtrim((string) config('app.url'), '/');
        if ($canonical === '') {
            return $next($request);
        }

        $parsed = parse_url($canonical);
        $canonicalHost = $parsed['host'] ?? null;
        $requestHost = $request->getHost();

        $loopbacks = ['127.0.0.1', 'localhost', '[::1]', '::1'];

        $canonicalIsLoopback = $canonicalHost && in_array($canonicalHost, $loopbacks, true);
        $requestIsLoopback = in_array($requestHost, $loopbacks, true);

        if (! $canonicalIsLoopback || ! $requestIsLoopback) {
            return $next($request);
        }

        $current = $request->getSchemeAndHttpHost();

        if (strcasecmp($canonical, $current) !== 0) {
            return redirect()->to($canonical.$request->getRequestUri());
        }

        return $next($request);
    }
}
