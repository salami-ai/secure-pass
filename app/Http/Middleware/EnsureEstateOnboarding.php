<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEstateOnboarding
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->needsEstateOnboarding()) {
            return $next($request);
        }

        if ($request->routeIs('app.onboarding.*', 'app.profile.*', 'app.billing.*', 'logout', 'billing.callback')) {
            return $next($request);
        }

        return redirect()->route('app.onboarding.show');
    }
}
