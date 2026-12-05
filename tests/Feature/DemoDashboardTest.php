<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_dashboard_loads_with_secure_pass_content(): void
    {
        $this->seed();

        $this->get(route('demo'))
            ->assertOk()
            ->assertSee('Secure Pass')
            ->assertSee('Ops demo dashboard')
            ->assertSee('WhatsApp first, SMS optional');
    }
}
