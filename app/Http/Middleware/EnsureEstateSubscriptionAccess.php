<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEstateSubscriptionAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->isPlatformAdmin() || ! $user->estate_id) {
            return $next($request);
        }

        $estate = $user->estate;
        if (! $estate) {
            return $next($request);
        }

        $estate->expireIfOverdue();
        $estate->refresh();

        if ($estate->hasOperationalAccess()) {
            return $next($request);
        }

        if ($request->routeIs('app.billing.*', 'app.profile.*', 'app.onboarding.*', 'logout', 'billing.callback')) {
            return $next($request);
        }

        if ($user->isEstateAdmin()) {
            return redirect()
                ->route('app.billing.show')
                ->with('error', 'Your estate trial has ended or the subscription is inactive. Complete payment to restore access.');
        }

        return response()->view('app.billing.blocked', [
            'estate' => $estate,
        ], 402);
    }
}
