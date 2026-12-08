<?php

namespace Tests\Feature;

use App\Models\ElectionNomination;
use App\Models\Estate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NominationFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_slug_resolves_perpetual_help_estate_when_stored_slug_differs(): void
    {
        $estate = $this->perpetualHelpEstate('maple-grove-estate');

        $this->get('/nominate/perpetual-help-estate')
            ->assertOk()
            ->assertSee('Perpetual Help Estate')
            ->assertSee('EXCO Election Nomination')
            ->assertSee('Election timeline')
            ->assertSee('Submit nomination');

        $this->get('/nominate/maple-grove-estate')
            ->assertOk()
            ->assertSee('Perpetual Help Estate');

        $this->get('/nominate?estate=perpetual-help-estate')
            ->assertOk()
            ->assertSee('Perpetual Help Estate');

        $this->post('/nominate/perpetual-help-estate', $this->nominationPayload())
            ->assertRedirect(route('nominations.thanks', ['estate' => $estate->slug]));

        $this->assertDatabaseHas('election_nominations', [
            'estate_id' => $estate->id,
            'nominee_name' => 'Ada Resident',
            'position' => 'chairman',
        ]);
    }

    public function test_unknown_estate_slug_is_not_found(): void
    {
        $this->perpetualHelpEstate('maple-grove-estate');

        $this->get('/nominate/this-slug-does-not-exist')
            ->assertNotFound();
    }

    private function perpetualHelpEstate(string $slug): Estate
    {
        return Estate::create([
            'name' => 'Perpetual Help Estate',
            'slug' => $slug,
            'city' => 'Lagos',
            'state' => 'Lagos',
            'contact_phone' => '+2348000000000',
            'contact_email' => 'estate@securepass.test',
            'subscription_plan' => 'growth',
            'subscription_status' => 'active',
            'max_units' => 100,
            'branding_color' => '#14b8a6',
            'elections_enabled' => true,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function nominationPayload(): array
    {
        return [
            'nominee_name' => 'Ada Resident',
            'nominee_unit' => 'A-12',
            'nominee_contact' => '08031112222',
            'position' => array_key_first(ElectionNomination::POSITIONS),
            'proposer_name' => 'Chidi Proposer',
            'proposer_unit' => 'B-04',
            'seconder_name' => 'Ngozi Seconder',
            'seconder_unit' => 'C-08',
        ];
    }
}
