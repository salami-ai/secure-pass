<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MarketingPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_marketing_landing_page_loads(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Secure Pass')
            ->assertSee('Estate gates, under control.')
            ->assertSee('View pricing');
    }

    public function test_pricing_page_loads_with_plans(): void
    {
        $this->get(route('pricing'))
            ->assertOk()
            ->assertSee('Plans that grow with your estate.')
            ->assertSee('Starter')
            ->assertSee('Growth')
            ->assertSee('Enterprise')
            ->assertSee('Annual')
            ->assertSee('Save 10%')
            ->assertSee('₦270,000')
            ->assertSee('₦594,000')
            ->assertSee('SMS delivery add-on')
            ->assertSee('EXCO election portal')
            ->assertSee('Bulk SMS');
    }

    public function test_features_and_contact_pages_load(): void
    {
        $this->get(route('features'))
            ->assertOk()
            ->assertSee('Visitor pass management')
            ->assertSee('EXCO election portal');

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('Tell us about your estate.')
            ->assertSee('Privacy Policy')
            ->assertSee('Terms of Service');
    }

    public function test_terms_and_privacy_pages_load_with_footer(): void
    {
        $this->get(route('terms'))
            ->assertOk()
            ->assertSee('Terms of Service')
            ->assertSee('All rights reserved')
            ->assertSee(route('privacy', absolute: false), false);

        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee('Privacy Policy')
            ->assertSee('Nigeria Data Protection Act')
            ->assertSee('Paystack')
            ->assertSee('Termii');
    }

    public function test_contact_form_requires_privacy_consent(): void
    {
        $this->from(route('contact'))
            ->post(route('contact.submit'), [
                'name' => 'Ada Manager',
                'email' => 'ada@estate.test',
                'estate_name' => 'Oakview Residency',
                'city' => 'Lagos',
                'state' => 'Lagos',
                'phone' => '08091112233',
                'units' => 120,
                'requested_plan' => 'growth',
                'requested_billing_interval' => 'year',
            ])
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors('privacy_consent');
    }

    public function test_contact_form_submission_flashes_status(): void
    {
        Queue::fake();

        $this->from(route('contact'))
            ->post(route('contact.submit'), [
                'name' => 'Ada Manager',
                'email' => 'ada@estate.test',
                'estate_name' => 'Oakview Residency',
                'city' => 'Lagos',
                'state' => 'Lagos',
                'phone' => '08091112233',
                'units' => 120,
                'requested_plan' => 'growth',
                'requested_billing_interval' => 'year',
                'message' => 'Need Growth plan with WhatsApp setup.',
                'privacy_consent' => '1',
            ])
            ->assertRedirect(route('contact'))
            ->assertSessionHas('status', 'Thanks Ada Manager. We received the request for Oakview Residency and emailed you a confirmation.');
    }
}
