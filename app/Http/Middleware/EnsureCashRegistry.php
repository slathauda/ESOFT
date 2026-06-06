<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCashRegistry
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        // Only applies to cashiers; admins and super admins are unrestricted
        if ($user && $user->isCashier()) {
            $registry = $user->todayRegistry();

            if (! $registry) {
                return redirect()->route('cash-registry.create')
                    ->with('warning', 'You must open your cash registry before creating invoices.');
            }

            if ($registry->isClosed()) {
                return redirect()->route('cash-registry.index')
                    ->with('warning', 'Your cash registry is closed for today. No further invoices can be created.');
            }
        }

        return $next($request);
    }
}
