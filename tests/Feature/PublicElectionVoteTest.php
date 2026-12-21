<?php

namespace Tests\Feature;

use App\Mail\ElectionVoteCodeMail;
use App\Mail\ElectionVoteReceiptMail;
use App\Models\AuditLog;
use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionCandidate;
use App\Models\ElectionPosition;
use App\Models\ElectionVote;
use App\Models\ElectionVoter;
use App\Models\ElectionVoterOtp;
use App\Models\Estate;
use App\Models\User;
use App\Services\PublicElectionVoting;
use App\Support\ElectionBallotKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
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

        $this->get(route('elections.public.show', $election->public_vote_token))
            ->assertOk()
            ->assertSee('Once you submit this ballot, it cannot be changed.')
            ->assertSee('I understand that my vote is final and cannot be changed.');

        $this->post(route('elections.public.cast', $election->public_vote_token), [
            'confirm' => '1',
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

    public function test_a_mail_failure_is_shown_and_does_not_keep_the_code(): void
    {
        [$election] = $this->ballot();
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'voter@example.com',
        ]);

        Log::spy();
        Mail::shouldReceive('to')
            ->once()
            ->andThrow(new RuntimeException('smtp down'));

        $this->post(route('elections.public.email', $election->public_vote_token), [
            'email' => 'voter@example.com',
        ])->assertRedirect()
            ->assertSessionHas('vote_error', PublicElectionVoting::FAILED);

        $this->assertDatabaseCount('election_voter_otps', 0);
        $this->get(route('elections.public.show', $election->public_vote_token))
            ->assertOk()
            ->assertDontSee('Enter your code');

        Log::shouldHaveReceived('error')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                $encoded = json_encode($context);

                return $message === 'Election voting code email failed.'
                    && ($context['exception'] ?? null) === RuntimeException::class
                    && $encoded !== false
                    && ! str_contains($encoded, 'voter@example.com');
            });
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

    public function test_a_submitted_ballot_is_final(): void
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

        $this->post(route('elections.public.email', $election->public_vote_token), [
            'email' => 'voter@example.com',
        ]);
        $this->post(route('elections.public.verify', $election->public_vote_token), [
            'code' => $this->sentCode(),
        ]);

        $this->post(route('elections.public.cast', $election->public_vote_token), [
            'choices' => [$position->id => $first->id],
        ])->assertSessionHasErrors('confirm');
        $this->assertDatabaseCount('election_ballots', 0);

        $this->post(route('elections.public.cast', $election->public_vote_token), [
            'confirm' => '1',
            'choices' => [$position->id => $first->id],
        ])->assertRedirect()
            ->assertSessionHas('vote_notice', 'Your ballot has been recorded.');

        $this->get(route('elections.public.show', $election->public_vote_token))
            ->assertOk()
            ->assertSee('You have already voted.')
            ->assertDontSee('Submit final ballot')
            ->assertDontSee($first->name);

        $this->post(route('elections.public.cast', $election->public_vote_token), [
            'confirm' => '1',
            'choices' => [$position->id => $second->id],
        ])->assertRedirect()
            ->assertSessionHas('vote_notice', 'You have already voted.');

        $this->assertSame(1, ElectionBallot::query()->count());
        $this->assertSame($first->id, ElectionBallot::query()->first()->election_candidate_id);
        $this->assertSame(1, AuditLog::query()->where('action', 'election.vote_cast')->count());
        $this->assertDatabaseMissing('audit_logs', ['action' => 'election.vote_changed']);

        $this->flushSession();
        Mail::fake();
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'other@example.com',
        ]);
        ElectionBallot::query()->create([
            'election_id' => $election->id,
            'election_position_id' => $position->id,
            'election_candidate_id' => $first->id,
            'voter_key' => ElectionBallotKey::for($election, 'other@example.com'),
            'cast_at' => now(),
        ]);

        $this->post(route('elections.public.email', $election->public_vote_token), [
            'email' => 'other@example.com',
        ]);
        $this->post(route('elections.public.verify', $election->public_vote_token), [
            'code' => $this->sentCode(),
        ]);
        $this->post(route('elections.public.cast', $election->public_vote_token), [
            'confirm' => '1',
            'choices' => [$position->id => $second->id],
        ])->assertSessionHas('vote_notice', 'You have already voted.');

        $this->assertSame(
            $first->id,
            ElectionBallot::query()
                ->where('voter_key', ElectionBallotKey::for($election, 'other@example.com'))
                ->value('election_candidate_id')
        );
        $this->assertSame(1, AuditLog::query()->where('action', 'election.vote_cast')->count());
    }

    public function test_a_recorded_vote_gets_a_receipt_without_revealing_choices(): void
    {
        [$election, $position, $candidate] = $this->ballot();
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'voter@example.com',
        ]);

        $this->signInAndCast($election, $position, $candidate);

        $voter = ElectionVoter::query()->where('email', 'voter@example.com')->firstOrFail();
        $this->assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{12}$/', (string) $voter->receipt_code);
        $this->assertArrayNotHasKey('receipt_code', ElectionBallot::query()->firstOrFail()->getAttributes());

        $recordedAt = $voter->voted_at->timezone('Africa/Lagos')->format('M j, Y g:i A');

        Mail::assertSent(ElectionVoteReceiptMail::class, function (ElectionVoteReceiptMail $mail) use ($voter, $election, $recordedAt, $candidate) {
            $html = $mail->render();

            return $mail->electionTitle === $election->title
                && $mail->receiptCode === $voter->receipt_code
                && $mail->recordedAt === $recordedAt
                && str_contains($html, 'Your vote is final')
                && ! str_contains($html, $candidate->name)
                && ! str_contains($html, 'voter@example.com');
        });

        $this->get(route('elections.public.show', $election->public_vote_token))
            ->assertOk()
            ->assertSee($voter->receipt_code)
            ->assertSee($recordedAt)
            ->assertSee('Your vote is final')
            ->assertDontSee($candidate->name);

        $audit = AuditLog::query()->where('action', 'election.vote_cast')->firstOrFail();
        $this->assertStringNotContainsString($voter->receipt_code, $audit->toJson());

        $this->get(route('elections.public.receipts', $election->public_vote_token))
            ->assertOk()
            ->assertSee('Receipts are published after the election closes.')
            ->assertDontSee($voter->receipt_code);

        $this->post(route('elections.public.receipts.check', $election->public_vote_token), [
            'receipt' => $voter->receipt_code,
        ])->assertRedirect()
            ->assertSessionHas('vote_notice', 'Receipts are published after the election closes.');

        $this->get(route('elections.public.receipts', $election->public_vote_token))
            ->assertDontSee('This receipt was counted.');
    }

    public function test_closed_election_publishes_receipts_in_alphabetical_order(): void
    {
        [$election] = $this->ballot();
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'later@example.com',
            'voted_at' => now(),
            'receipt_code' => 'ZZZZZZZZZZZ2',
        ]);
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'earlier@example.com',
            'voted_at' => now()->subHour(),
            'receipt_code' => 'AAAAAAAAAAAA',
        ]);
        $election->forceFill(['status' => 'closed'])->save();

        $this->get(route('elections.public.receipts', $election->public_vote_token))
            ->assertOk()
            ->assertSee('2 votes recorded')
            ->assertSeeInOrder(['AAAAAAAAAAAA', 'ZZZZZZZZZZZ2'])
            ->assertDontSee('later@example.com')
            ->assertDontSee('earlier@example.com');

        $this->post(route('elections.public.receipts.check', $election->public_vote_token), [
            'receipt' => 'aaaa aaaaaaaa',
        ])->assertSessionHas('receipt_result', 'counted');

        $this->get(route('elections.public.receipts', $election->public_vote_token))
            ->assertSee('This receipt was counted.');

        $this->post(route('elections.public.receipts.check', $election->public_vote_token), [
            'receipt' => 'NOTAVALIDCODE',
        ])->assertSessionHas('receipt_result', 'not_found');

        $this->get(route('elections.public.receipts', $election->public_vote_token))
            ->assertSee('That receipt was not found.');
    }

    public function test_a_receipt_email_failure_still_keeps_the_vote(): void
    {
        [$election, $position, $candidate] = $this->ballot();
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'voter@example.com',
        ]);

        $this->post(route('elections.public.email', $election->public_vote_token), [
            'email' => 'voter@example.com',
        ]);
        $this->post(route('elections.public.verify', $election->public_vote_token), [
            'code' => $this->sentCode(),
        ]);

        Log::spy();
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('smtp down'));

        $this->post(route('elections.public.cast', $election->public_vote_token), [
            'confirm' => '1',
            'choices' => [$position->id => $candidate->id],
        ])->assertRedirect()
            ->assertSessionHas('vote_notice', 'Your ballot has been recorded.');

        $voter = ElectionVoter::query()->where('email', 'voter@example.com')->firstOrFail();
        $this->assertNotNull($voter->receipt_code);
        $this->assertSame(1, ElectionBallot::query()->count());

        $this->get(route('elections.public.show', $election->public_vote_token))
            ->assertOk()
            ->assertSee($voter->receipt_code)
            ->assertSee('Your vote is final');

        Log::shouldHaveReceived('error')
            ->once()
            ->withArgs(function (string $message, array $context) use ($voter): bool {
                $encoded = json_encode($context);

                return $message === 'Election vote receipt email failed.'
                    && ($context['exception'] ?? null) === RuntimeException::class
                    && $encoded !== false
                    && ! str_contains($encoded, (string) $voter->receipt_code)
                    && ! str_contains($encoded, 'voter@example.com');
            });
    }

    public function test_next_voter_clears_the_session_for_someone_else(): void
    {
        [$election, $position, $candidate] = $this->ballot();
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'voter@example.com',
        ]);
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'next@example.com',
        ]);

        $this->signInAndCast($election, $position, $candidate);
        $receipt = ElectionVoter::query()->where('email', 'voter@example.com')->value('receipt_code');

        $this->get(route('elections.public.show', $election->public_vote_token))
            ->assertOk()
            ->assertSee('Next voter')
            ->assertSee($receipt)
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->post(route('elections.public.sign-out', $election->public_vote_token))
            ->assertRedirect(route('elections.public.show', $election->public_vote_token));

        $this->get(route('elections.public.show', $election->public_vote_token))
            ->assertOk()
            ->assertSee('Vote with your email')
            ->assertDontSee($receipt);

        $this->post(route('elections.public.email', $election->public_vote_token), [
            'email' => 'next@example.com',
        ])->assertSessionHas('vote_notice', PublicElectionVoting::NOTICE);

        $this->get(route('elections.public.show', $election->public_vote_token))
            ->assertOk()
            ->assertSee('Enter your code')
            ->assertSee('Not you? Use a different email')
            ->assertDontSee($receipt)
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_idle_voter_session_ends_and_cannot_cast(): void
    {
        $this->assertSame(5, (int) config('election.voter_idle_minutes'));

        [$election, $position, $candidate] = $this->ballot();
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'voter@example.com',
        ]);

        $this->post(route('elections.public.email', $election->public_vote_token), [
            'email' => 'voter@example.com',
        ]);
        $this->post(route('elections.public.verify', $election->public_vote_token), [
            'code' => $this->sentCode(),
        ]);

        $this->get(route('elections.public.show', $election->public_vote_token))
            ->assertOk()
            ->assertSee('Submit final ballot')
            ->assertSee('Not you? Use a different email')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->travelTo(now()->addMinutes(5)->addSecond());

        $this->post(route('elections.public.cast', $election->public_vote_token), [
            'confirm' => '1',
            'choices' => [$position->id => $candidate->id],
        ])->assertRedirect(route('elections.public.show', $election->public_vote_token))
            ->assertSessionHas('vote_notice', PublicElectionVoting::EXPIRED);

        $this->assertDatabaseCount('election_ballots', 0);

        $this->get(route('elections.public.show', $election->public_vote_token))
            ->assertOk()
            ->assertSee('Vote with your email')
            ->assertSee(PublicElectionVoting::EXPIRED)
            ->assertDontSee('Submit final ballot');

        $this->travelBack();
    }

    public function test_not_you_returns_to_the_email_screen(): void
    {
        [$election] = $this->ballot();
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'voter@example.com',
        ]);

        $this->post(route('elections.public.email', $election->public_vote_token), [
            'email' => 'voter@example.com',
        ]);

        $this->post(route('elections.public.sign-out', $election->public_vote_token))
            ->assertRedirect(route('elections.public.show', $election->public_vote_token));

        $this->get(route('elections.public.show', $election->public_vote_token))
            ->assertOk()
            ->assertSee('Vote with your email')
            ->assertDontSee('Enter your code');
    }

    public function test_an_email_that_already_voted_is_told_to_use_another(): void
    {
        [$election] = $this->ballot();
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'voter@example.com',
            'voted_at' => now(),
            'receipt_code' => 'AAAAAAAAAAAA',
        ]);

        $this->post(route('elections.public.email', $election->public_vote_token), [
            'email' => 'voter@example.com',
        ])->assertRedirect(route('elections.public.show', $election->public_vote_token))
            ->assertSessionHas('vote_error', PublicElectionVoting::ALREADY);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('election_voter_otps', 0);

        $this->get(route('elections.public.show', $election->public_vote_token))
            ->assertOk()
            ->assertSee('This email has already voted.')
            ->assertSee('Use a different email')
            ->assertDontSee('AAAAAAAAAAAA')
            ->assertDontSee('Enter your code');
    }

    public function test_resident_login_cannot_vote_in_an_email_election(): void
    {
        [$election, $position, $candidate] = $this->ballot();
        $resident = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();
        $admin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();

        $this->actingAs($resident)
            ->get(route('resident.elections.show', $election))
            ->assertOk()
            ->assertSee('Ask your estate admin for that temporary link.')
            ->assertDontSee('Cast ballot');

        $this->actingAs($resident)
            ->post(route('resident.elections.vote', $election), [
                'choices' => [$position->id => $candidate->id],
            ])
            ->assertRedirect(route('resident.elections.show', $election));

        $this->assertDatabaseMissing('election_votes', [
            'election_id' => $election->id,
        ]);

        ElectionVote::query()->create([
            'election_id' => $election->id,
            'election_position_id' => $position->id,
            'election_candidate_id' => $candidate->id,
            'voter_user_id' => $resident->id,
            'cast_at' => now(),
        ]);
        ElectionBallot::query()->create([
            'election_id' => $election->id,
            'election_position_id' => $position->id,
            'election_candidate_id' => $candidate->id,
            'voter_key' => ElectionBallotKey::for($election, 'voter@example.com'),
            'cast_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('app.elections.show', $election));
        $response->assertOk();
        $totals = $response->viewData('results')->first()['totals'];
        $this->assertSame(1, $totals->firstWhere('candidate.id', $candidate->id)['votes']);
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
            'confirm' => '1',
            'choices' => [$position->id => $candidate->id],
        ])->assertRedirect()
            ->assertSessionHas('vote_notice', 'Your ballot has been recorded.');
    }
}
