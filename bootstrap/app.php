<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->alias([
            'platform' => \App\Http\Middleware\EnsurePlatformAdmin::class,
            'estate.subscription' => \App\Http\Middleware\EnsureEstateSubscriptionAccess::class,
            'estate.onboarding' => \App\Http\Middleware\EnsureEstateOnboarding::class,
            'estate.addon' => \App\Http\Middleware\EnsureEstateAddon::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'webhooks/paystack',
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(function () {
            $user = auth()->user();

            return $user?->homeRouteName()
                ? route($user->homeRouteName())
                : route('app.dashboard');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
