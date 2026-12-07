<?php

namespace Tests\Feature;

use App\Mail\ElectionVoteCodeMail;
use App\Models\AuditLog;
use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionCandidate;
use App\Models\ElectionPosition;
use App\Models\ElectionVoter;
use App\Models\ElectionVoterOtp;
use App\Models\Estate;
use App\Models\User;
use App\Services\PublicElectionVoting;
use App\Support\ElectionBallotKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicElectionVoteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Mail::fake();
    }

    public function test_only_listed_emails_receive_a_code_and_can_vote(): void
    {
        [$election, $position, $candidate] = $this->ballot();
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'voter@example.com',
        ]);

        $this->post(route('elections.public.email', $election->public_vote_token), [
            'email' => 'stranger@example.com',
        ])->assertRedirect(route('elections.public.show', $election->public_vote_token))
            ->assertSessionHas('vote_notice', PublicElectionVoting::NOTICE);

        Mail::assertNothingSent();

        $this->post(route('elections.public.cast', $election->public_vote_token), [
            'choices' => [$position->id => $candidate->id],
        ])->assertRedirect(route('elections.public.show', $election->public_vote_token));

        $this->assertDatabaseCount('election_ballots', 0);

        $this->flushSession();

        $this->post(route('elections.public.email', $election->public_vote_token), [
            'email' => 'Voter@Example.com',
        ])->assertRedirect()
            ->assertSessionHas('vote_notice', PublicElectionVoting::NOTICE);

        $code = $this->sentCode();

        $this->post(route('elections.public.verify', $election->public_vote_token), [
            'code' => $code,
        ])->assertRedirect(route('elections.public.show', $election->public_vote_token));

        $this->post(route('elections.public.cast', $election->public_vote_token), [
            'choices' => [$position->id => $candidate->id],
        ])->assertRedirect()
            ->assertSessionHas('vote_notice', 'Your ballot has been recorded.');

        $ballot = ElectionBallot::query()->firstOrFail();
        $this->assertSame($candidate->id, $ballot->election_candidate_id);
        $this->assertSame(
            ElectionBallotKey::for($election, 'voter@example.com'),
            $ballot->voter_key
        );
        $this->assertArrayNotHasKey('email', $ballot->getAttributes());
        $this->assertNotNull(ElectionVoter::query()->where('email', 'voter@example.com')->first()->voted_at);
        $this->assertNotNull(ElectionVoterOtp::query()->first()->consumed_at);

        $logged = AuditLog::query()->whereIn('action', [
            'election.otp_requested',
            'election.otp_verified',
            'election.vote_cast',
        ])->get()->toJson();
        $this->assertStringNotContainsString('voter@example.com', $logged);
        $this->assertStringNotContainsString($code, $logged);
        $this->assertStringNotContainsString($candidate->name, $logged);
    }

    public function test_otp_expires_and_locks_after_five_attempts(): void
    {
        [$election] = $this->ballot();
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'voter@example.com',
        ]);

        $this->post(route('elections.public.email', $election->public_vote_token), [
            'email' => 'voter@example.com',
        ]);
        $code = $this->sentCode();

        ElectionVoterOtp::query()->first()->forceFill([
            'expires_at' => now()->subMinute(),
        ])->save();

        $this->post(route('elections.public.verify', $election->public_vote_token), [
            'code' => $code,
        ])->assertSessionHas('vote_error', PublicElectionVoting::INVALID);

        $this->get(route('elections.public.show', $election->public_vote_token))
            ->assertOk()
            ->assertDontSee('Cast ballot');

        $this->flushSession();
        Cache::flush();
        Mail::fake();

        $this->post(route('elections.public.email', $election->public_vote_token), [
            'email' => 'voter@example.com',
        ]);
        $fresh = $this->sentCode();
        $wrong = $fresh === '000000' ? '111111' : '000000';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('elections.public.verify', $election->public_vote_token), [
                'code' => $wrong,
            ])->assertSessionHas('vote_error', PublicElectionVoting::INVALID);
        }

        $this->post(route('elections.public.verify', $election->public_vote_token), [
            'code' => $fresh,
        ])->assertSessionHas('vote_error', PublicElectionVoting::INVALID);

        $otp = ElectionVoterOtp::query()->whereNull('consumed_at')->first();
        $this->assertNotNull($otp);
        $this->assertGreaterThanOrEqual(5, $otp->attempts);
        $this->assertNull($otp->consumed_at);
    }

    public function test_closed_election_rejects_a_ballot(): void
    {
        [$election, $position, $candidate] = $this->ballot();
        $election->forceFill(['status' => 'closed'])->save();

        $this->get(route('elections.public.show', $election->public_vote_token))
            ->assertOk()
            ->assertSee('Voting is not open right now.')
            ->assertDontSee('Cast ballot');

        $this->post(route('elections.public.cast', $election->public_vote_token), [
            'choices' => [$position->id => $candidate->id],
        ])->assertRedirect(route('elections.public.show', $election->public_vote_token));

        $this->assertDatabaseCount('election_ballots', 0);

        $election->forceFill([
            'status' => 'open',
            'ends_at' => now()->subMinute(),
        ])->save();

        $this->get(route('elections.public.show', $election->public_vote_token))
            ->assertOk()
            ->assertSee('Voting is not open right now.');
        $this->assertSame('closed', $election->fresh()->status);
    }

    public function test_voter_can_change_a_ballot_until_voting_closes(): void
    {
        [$election, $position, $first] = $this->ballot();
        $second = ElectionCandidate::create([
            'election_position_id' => $position->id,
            'name' => 'Bola Ade',
        ]);
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'voter@example.com',
        ]);

        $this->signInAndCast($election, $position, $first);

        $this->post(route('elections.public.cast', $election->public_vote_token), [
            'choices' => [$position->id => $second->id],
        ])->assertRedirect()
            ->assertSessionHas('vote_notice', 'Your ballot has been updated.');

        $this->assertSame(1, ElectionBallot::query()->count());
        $this->assertSame($second->id, ElectionBallot::query()->first()->election_candidate_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'election.vote_changed']);

        $audit = AuditLog::query()->where('action', 'election.vote_changed')->firstOrFail();
        $this->assertStringNotContainsString('voter@example.com', $audit->toJson());
        $this->assertStringNotContainsString('Bola Ade', $audit->toJson());
        $this->assertNull($audit->details);
    }

    public function test_estate_admin_manages_only_their_own_voter_list(): void
    {
        [$election] = $this->ballot();
        $oakAdmin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();
        $mapleAdmin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();
        Estate::query()->findOrFail(2)->forceFill(['elections_enabled' => true])->save();

        $this->actingAs($oakAdmin)
            ->post(route('app.elections.voters.store', $election), [
                'emails' => "Oak Voter <ignored>\nlisted@oak.test, ALSO@oak.test",
                'voters_file' => UploadedFile::fake()->createWithContent(
                    'voters.csv',
                    "email\ncsv@oak.test\n"
                ),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('election_voters', [
            'election_id' => $election->id,
            'email' => 'listed@oak.test',
        ]);
        $this->assertDatabaseHas('election_voters', [
            'election_id' => $election->id,
            'email' => 'also@oak.test',
        ]);
        $this->assertDatabaseHas('election_voters', [
            'election_id' => $election->id,
            'email' => 'csv@oak.test',
        ]);

        $this->actingAs($oakAdmin)
            ->get(route('app.elections.show', $election))
            ->assertOk()
            ->assertSee('listed@oak.test')
            ->assertSee('Not yet')
            ->assertDontSee(ElectionBallotKey::for($election, 'listed@oak.test'));

        $this->actingAs($mapleAdmin)
            ->post(route('app.elections.voters.store', $election), [
                'emails' => 'intruder@maple.test',
            ])
            ->assertForbidden();

        $this->actingAs($mapleAdmin)
            ->get(route('app.elections.show', $election))
            ->assertForbidden();

        $this->assertDatabaseMissing('election_voters', [
            'email' => 'intruder@maple.test',
        ]);
    }

    /**
     * @return array{0: Election, 1: ElectionPosition, 2: ElectionCandidate}
     */
    private function ballot(): array
    {
        $this->seed();

        $election = Election::create([
            'estate_id' => 1,
            'title' => 'Public EXCO vote',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
            'status' => 'open',
            'public_vote_token' => Str::random(48),
            'public_vote_enabled' => true,
        ]);
        $position = $election->positions()->create([
            'title' => 'Chairman',
            'sort_order' => 0,
        ]);
        $candidate = $position->candidates()->create([
            'name' => 'Ada Nominee',
        ]);

        return [$election, $position, $candidate];
    }

    private function sentCode(): string
    {
        $code = null;
        Mail::assertSent(ElectionVoteCodeMail::class, function (ElectionVoteCodeMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return $code;
    }

    private function signInAndCast(Election $election, ElectionPosition $position, ElectionCandidate $candidate): void
    {
        $this->post(route('elections.public.email', $election->public_vote_token), [
            'email' => 'voter@example.com',
        ]);

        $this->post(route('elections.public.verify', $election->public_vote_token), [
            'code' => $this->sentCode(),
        ])->assertRedirect();

        $this->post(route('elections.public.cast', $election->public_vote_token), [
            'choices' => [$position->id => $candidate->id],
        ])->assertRedirect()
            ->assertSessionHas('vote_notice', 'Your ballot has been recorded.');
    }
}
