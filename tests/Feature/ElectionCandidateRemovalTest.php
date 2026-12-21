<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionNomination;
use App\Models\Estate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ElectionCandidateRemovalTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $filesBefore = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->filesBefore = glob(public_path('uploads/candidates/*')) ?: [];
    }

    protected function tearDown(): void
    {
        foreach (array_diff(glob(public_path('uploads/candidates/*')) ?: [], $this->filesBefore) as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        parent::tearDown();
    }

    public function test_estate_admin_can_remove_a_declined_nominee_while_the_election_is_draft(): void
    {
        [$election, $position, $candidate, $nomination, $admin] = $this->nominatedCandidate();

        $this->actingAs($admin)
            ->post(route('app.elections.candidates.photo.update', [$election, $candidate]), [
                'photo' => UploadedFile::fake()->image('richard.jpg', 200, 240),
            ])
            ->assertRedirect();

        $candidate->refresh();
        $photo = public_path((string) $candidate->photo_path);
        $this->assertFileExists($photo);

        $this->actingAs($admin)
            ->get(route('app.elections.show', $election))
            ->assertOk()
            ->assertSee('Remove candidate')
            ->assertSee('Declined nomination');

        $this->actingAs($admin)
            ->from(route('app.elections.show', $election))
            ->delete(route('app.elections.candidates.destroy', [$election, $candidate]), [
                'reason' => 'Declined nomination',
                'confirm' => '1',
            ])
            ->assertRedirect(route('app.elections.show', $election))
            ->assertSessionHas('status', 'Richard Igwe was removed from Chairman. The nomination is marked declined.');

        $this->assertDatabaseMissing('election_candidates', ['id' => $candidate->id]);
        $this->assertFileDoesNotExist($photo);
        $this->assertSame('declined', $nomination->fresh()->status);
        $this->assertSame('Declined nomination', $nomination->fresh()->rejection_reason);

        $this->actingAs($admin)
            ->get(route('app.elections.show', $election))
            ->assertOk()
            ->assertDontSee('Richard Igwe — Chairman');

        $this->actingAs($admin)
            ->post(route('app.elections.candidates.store', $election), [
                'nomination_id' => $nomination->id,
            ])
            ->assertStatus(422);

        $this->assertSame(0, $position->candidates()->count());

        $log = AuditLog::query()->where('action', 'election.candidate_removed')->firstOrFail();
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame($election->estate_id, $log->estate_id);
        $this->assertStringContainsString('Richard Igwe', $log->summary);
        $this->assertStringContainsString('Chairman', $log->summary);
        $this->assertStringContainsString('Declined nomination', $log->summary);
        $this->assertSame('Declined nomination', $log->details['reason']['to'] ?? null);
        $this->assertStringNotContainsString('@', (string) json_encode($log->details));
    }

    public function test_removal_is_limited_to_the_owning_estate_and_a_draft_election(): void
    {
        [$election, , $candidate, , $admin] = $this->nominatedCandidate();
        $mapleAdmin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();
        Estate::query()->findOrFail(2)->forceFill(['elections_enabled' => true])->save();

        $payload = ['reason' => 'Declined nomination', 'confirm' => '1'];

        $this->actingAs($mapleAdmin)
            ->delete(route('app.elections.candidates.destroy', [$election, $candidate]), $payload)
            ->assertForbidden();

        $election->update(['status' => 'open']);

        $this->actingAs($admin)
            ->delete(route('app.elections.candidates.destroy', [$election, $candidate]), $payload)
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('app.elections.show', $election))
            ->assertOk()
            ->assertDontSee('Remove candidate');

        $this->assertDatabaseHas('election_candidates', ['id' => $candidate->id]);
    }

    public function test_removal_requires_a_reason_and_confirmation(): void
    {
        [$election, , $candidate, , $admin] = $this->nominatedCandidate();

        $this->actingAs($admin)
            ->from(route('app.elections.show', $election))
            ->delete(route('app.elections.candidates.destroy', [$election, $candidate]), [
                'confirm' => '1',
            ])
            ->assertRedirect(route('app.elections.show', $election))
            ->assertSessionHasErrors('reason');

        $this->actingAs($admin)
            ->from(route('app.elections.show', $election))
            ->delete(route('app.elections.candidates.destroy', [$election, $candidate]), [
                'reason' => 'Declined nomination',
            ])
            ->assertRedirect(route('app.elections.show', $election))
            ->assertSessionHasErrors('confirm');

        $this->assertDatabaseHas('election_candidates', ['id' => $candidate->id]);
    }

    public function test_a_candidate_with_a_ballot_cannot_be_removed(): void
    {
        [$election, $position, $candidate, $nomination, $admin] = $this->nominatedCandidate();

        ElectionBallot::create([
            'election_id' => $election->id,
            'election_position_id' => $position->id,
            'election_candidate_id' => $candidate->id,
            'voter_key' => hash('sha256', 'already-voted'),
            'cast_at' => now(),
        ]);

        $this->actingAs($admin)
            ->from(route('app.elections.show', $election))
            ->delete(route('app.elections.candidates.destroy', [$election, $candidate]), [
                'reason' => 'Declined nomination',
                'confirm' => '1',
            ])
            ->assertRedirect(route('app.elections.show', $election))
            ->assertSessionHas('error', 'Richard Igwe cannot be removed because a ballot has already been recorded.');

        $this->assertDatabaseHas('election_candidates', ['id' => $candidate->id]);
        $this->assertSame('accepted', $nomination->fresh()->status);
        $this->assertDatabaseCount('election_ballots', 1);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'election.candidate_removed']);
    }

    /**
     * @return array{0: Election, 1: \App\Models\ElectionPosition, 2: \App\Models\ElectionCandidate, 3: ElectionNomination, 4: User}
     */
    private function nominatedCandidate(): array
    {
        $this->seed();

        $election = Election::create([
            'estate_id' => 1,
            'title' => 'Removal draft',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(2),
            'status' => 'draft',
        ]);
        $position = $election->positions()->create(['title' => 'Chairman', 'sort_order' => 0]);
        $nomination = ElectionNomination::create([
            'estate_id' => 1,
            'nominee_name' => 'Richard Igwe',
            'nominee_unit' => 'A-1',
            'nominee_contact' => '08030002222',
            'position' => 'chairman',
            'proposer_name' => 'Proposer',
            'proposer_unit' => 'A-2',
            'seconder_name' => 'Seconder',
            'seconder_unit' => 'A-3',
            'status' => 'accepted',
        ]);
        $candidate = $position->candidates()->create([
            'name' => 'Richard Igwe',
            'manifesto' => $nomination->manifesto,
        ]);
        $admin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();

        return [$election, $position, $candidate, $nomination, $admin];
    }
}
