<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\Middleware\StartSession;
use Tests\TestCase;

class OneTimeMigrationRouteTest extends TestCase
{
    use RefreshDatabase;

    private const PATH = '/run-migrations-5cf0f5e8be1330ad19b9fe6ef5e35ab24cc9e262cac63fdf';

    public function test_route_skips_the_web_middleware_group(): void
    {
        $route = app('router')->getRoutes()->match(
            \Illuminate\Http\Request::create(self::PATH, 'GET')
        );

        $this->assertContains('web', $route->excludedMiddleware());
        $this->assertNotContains(
            StartSession::class,
            app('router')->gatherRouteMiddleware($route)
        );
    }

    public function test_route_runs_pending_migrations_and_returns_plain_text(): void
    {
        $this->get(self::PATH)
            ->assertOk()
            ->assertHeader('content-type', 'text/plain; charset=UTF-8')
            ->assertSee('Migrations completed.', false)
            ->assertSee('Nothing to migrate.', false)
            ->assertSee('Delete this route from routes/web.php now.', false)
            ->assertDontSee('Database seeding', false);
    }
}
