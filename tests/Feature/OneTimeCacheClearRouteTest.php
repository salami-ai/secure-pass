<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Tests\TestCase;

class OneTimeCacheClearRouteTest extends TestCase
{
    private const PATH = '/clear-cache-aca4a822668bea77a7f9299a9e7a1a5f1a00c282c8d4dc3b';

    public function test_route_skips_the_web_middleware_group(): void
    {
        $route = app('router')->getRoutes()->match(Request::create(self::PATH, 'GET'));

        $this->assertContains('web', $route->excludedMiddleware());
        $this->assertNotContains(
            StartSession::class,
            app('router')->gatherRouteMiddleware($route)
        );
    }

    public function test_route_clears_cache_and_config_and_returns_plain_text(): void
    {
        $this->get(self::PATH)
            ->assertOk()
            ->assertHeader('content-type', 'text/plain; charset=UTF-8')
            ->assertSee('Cache and config cleared.', false)
            ->assertSee('$ cache:clear', false)
            ->assertSee('Application cache cleared successfully.', false)
            ->assertSee('$ config:clear', false)
            ->assertSee('Configuration cache cleared successfully.', false)
            ->assertSee('Delete this route from routes/web.php now.', false)
            ->assertDontSee('migrate', false);
    }
}
