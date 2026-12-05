<?php

namespace App\Http\Middleware;

use App\Support\EstateAddons;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEstateAddon
{
    public function handle(Request $request, Closure $next, string $addon): Response
    {
        $user = $request->user();
        abort_unless($user, 403);

        if ($user->isPlatformAdmin()) {
            abort(403, EstateAddons::label($addon).' is managed from each estate workspace.');
        }

        $estate = $user->estate;
        abort_unless(
            $estate?->hasAddon($addon),
            403,
            EstateAddons::label($addon).' is not enabled for this estate. Ask Secure Pass to activate the add-on.'
        );

        return $next($request);
    }
}
