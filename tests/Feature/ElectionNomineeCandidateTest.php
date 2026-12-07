<?php

namespace Tests\Feature;

use App\Models\Election;
use App\Models\ElectionNomination;
use App\Models\Estate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ElectionNomineeCandidateTest extends TestCase
{
    use RefreshDatabase;

    public function test_estate_admin_can_add_accepted_nominees_from_their_estate_only(): void
    {
        $this->seed();

        $oak = Estate::query()->findOrFail(1);
        $maple = Estate::query()->findOrFail(2);
        $oakAdmin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();
        $mapleAdmin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();

        $election = Election::create([
            'estate_id' => $oak->id,
            'title' => 'Nominee ballot',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(2),
            'status' => 'draft',
        ]);
        $chair = $election->positions()->create(['title' => 'Chairman', 'sort_order' => 0]);

        $accepted = $this->nomination($oak, 'Ada Approved', 'chairman', 'accepted', 'Keep the gates staffed.');
        $this->nomination($oak, 'Pending Person', 'chairman', 'pending');
        $otherEstate = $this->nomination($maple, 'Maple Nominee', 'chairman', 'accepted');

        $this->actingAs($oakAdmin)
            ->get(route('app.elections.show', $election))
            ->assertOk()
            ->assertSee('Ada Approved')
            ->assertSee('B-2')
            ->assertDontSee('Pending Person')
            ->assertDontSee('Maple Nominee');

        $this->actingAs($oakAdmin)
            ->post(route('app.elections.candidates.store', $election), [
                'nomination_id' => $accepted->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('election_candidates', [
            'election_position_id' => $chair->id,
            'name' => 'Ada Approved',
            'manifesto' => 'Keep the gates staffed.',
        ]);

        $this->actingAs($oakAdmin)
            ->post(route('app.elections.candidates.store', $election), [
                'nomination_id' => $otherEstate->id,
            ])
            ->assertStatus(422);

        $this->assertDatabaseMissing('election_candidates', [
            'name' => 'Maple Nominee',
        ]);

        $this->actingAs($mapleAdmin)
            ->get(route('app.elections.show', $election))
            ->assertForbidden();
    }

    private function nomination(Estate $estate, string $name, string $position, string $status, ?string $manifesto = null): ElectionNomination
    {
        return ElectionNomination::create([
            'estate_id' => $estate->id,
            'nominee_name' => $name,
            'nominee_unit' => 'B-2',
            'nominee_contact' => '08030001111',
            'position' => $position,
            'proposer_name' => 'Proposer',
            'proposer_unit' => 'B-3',
            'seconder_name' => 'Seconder',
            'seconder_unit' => 'B-4',
            'manifesto' => $manifesto,
            'status' => $status,
        ]);
    }
}
