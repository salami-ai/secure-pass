<?php

namespace Tests\Feature;

use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionCandidate;
use App\Models\ElectionPosition;
use App\Models\ElectionVote;
use App\Models\ElectionVoter;
use App\Models\Estate;
use App\Models\User;
use App\Support\ElectionResults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ElectionResultsTest extends TestCase
{
    use RefreshDatabase;

    public function test_results_stay_hidden_until_the_election_is_closed(): void
    {
        $this->seed();
        $election = $this->election('open');
        $position = $election->positions()->create(['title' => 'Chairman', 'sort_order' => 0]);
        $candidate = $position->candidates()->create(['name' => 'Hidden Nominee']);
        $this->ballot($election, $position, $candidate, 'hidden-voter');
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'secret-voter@example.com',
            'voted_at' => now(),
            'receipt_code' => 'SECRETRECEIPT',
        ]);

        $this->get(route('elections.public.results', $election->public_vote_token))
            ->assertOk()
            ->assertSee('Results are published after the election closes.')
            ->assertSee('View receipt list')
            ->assertDontSee('Hidden Nominee')
            ->assertDontSee('Turnout')
            ->assertDontSee('Margin of victory')
            ->assertDontSee('secret-voter@example.com')
            ->assertDontSee('SECRETRECEIPT')
            ->assertDontSee('Print results');

        $this->get(route('elections.public.results.print', $election->public_vote_token))
            ->assertOk()
            ->assertSee('Results are published after the election closes.')
            ->assertDontSee('Hidden Nominee')
            ->assertDontSee('Electoral Umpire');

        $this->get(route('elections.public.receipts', $election->public_vote_token))
            ->assertOk()
            ->assertSee('View results');

        $this->get(route('elections.public.results', Str::random(48)))
            ->assertNotFound();
    }

    public function test_closed_results_show_winner_tie_unopposed_and_ignore_resident_votes(): void
    {
        $this->seed();
        $election = $this->election('closed');
        $chairman = $election->positions()->create(['title' => 'Chairman', 'sort_order' => 0]);
        $secretary = $election->positions()->create(['title' => 'Secretary', 'sort_order' => 1]);
        $treasurer = $election->positions()->create(['title' => 'Treasurer', 'sort_order' => 2]);

        $ada = $chairman->candidates()->create(['name' => 'Ada Nominee']);
        $bola = $chairman->candidates()->create(['name' => 'Bola Kane']);
        $kemi = $secretary->candidates()->create(['name' => 'Kemi Ade']);
        $tunde = $secretary->candidates()->create(['name' => 'Tunde Bala']);
        $ngozi = $treasurer->candidates()->create(['name' => 'Ngozi Eze']);

        $this->ballot($election, $chairman, $ada, 'voter-1');
        $this->ballot($election, $chairman, $ada, 'voter-2');
        $this->ballot($election, $chairman, $bola, 'voter-3');

        $this->ballot($election, $secretary, $kemi, 'voter-1');
        $this->ballot($election, $secretary, $kemi, 'voter-2');
        $this->ballot($election, $secretary, $tunde, 'voter-3');
        $this->ballot($election, $secretary, $tunde, 'voter-4');

        $this->ballot($election, $treasurer, $ngozi, 'voter-1');
        $this->ballot($election, $treasurer, $ngozi, 'voter-2');
        $this->ballot($election, $treasurer, $ngozi, 'voter-3');

        ElectionVote::create([
            'election_id' => $election->id,
            'election_position_id' => $chairman->id,
            'election_candidate_id' => $ada->id,
            'voter_user_id' => User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail()->id,
            'cast_at' => now(),
        ]);

        foreach (['one@example.com', 'two@example.com', 'three@example.com'] as $index => $email) {
            ElectionVoter::create([
                'election_id' => $election->id,
                'email' => $email,
                'voted_at' => now(),
                'receipt_code' => 'RCPT'.str_pad((string) ($index + 1), 8, '0', STR_PAD_LEFT),
            ]);
        }
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'waiting@example.com',
        ]);

        $election->refresh();
        $closeLabel = $election->ends_at->timezone('Africa/Lagos')->format('M j, Y g:i A');

        $page = $this->get(route('elections.public.results', $election->public_vote_token));
        $page->assertOk()
            ->assertSee('Closed: '.$closeLabel)
            ->assertSee('Turnout: 3 of 4 listed voters (75%)')
            ->assertSee('Ada Nominee')
            ->assertSee('2 votes')
            ->assertSee('66.7%')
            ->assertSee('Bola Kane')
            ->assertSee('33.3%')
            ->assertSee('Margin of victory: 1 vote')
            ->assertSee('3 ballots for this position')
            ->assertSee('3 receipts')
            ->assertSee('Tie: result to be resolved')
            ->assertSee('Tied candidates: Kemi Ade, Tunde Bala')
            ->assertSee('resolved per election procedures')
            ->assertSee('Elected unopposed')
            ->assertSee('Ngozi Eze')
            ->assertSee('aria-hidden="true"', false)
            ->assertSee('View receipt list')
            ->assertSee('Print results')
            ->assertDontSee('one@example.com')
            ->assertDontSee('RCPT00000001')
            ->assertDontSee(hash('sha256', 'voter-1'));

        $html = $page->getContent();
        $tie = substr($html, (int) strpos($html, 'Secretary'), (int) strpos($html, 'Treasurer') - (int) strpos($html, 'Secretary'));
        $this->assertStringContainsString('Tie: result to be resolved', $tie);
        $this->assertStringNotContainsString('data-winner', $tie);
        $this->assertStringContainsString('data-winner="1"', $html);

        $election->update(['public_vote_enabled' => false]);

        $this->get(route('elections.public.show', $election->public_vote_token))->assertNotFound();
        $this->get(route('elections.public.results', $election->public_vote_token))
            ->assertOk()
            ->assertSee('Ada Nominee');

        $print = $this->get(route('elections.public.results.print', $election->public_vote_token));
        $print->assertOk()
            ->assertSee('size: A4')
            ->assertSee('Pastor Akeem Salami')
            ->assertSee('Electoral Umpire')
            ->assertSee('Turnout: 3 of 4 listed voters (75%)')
            ->assertDontSee('one@example.com');
    }

    public function test_admin_announcement_is_estate_scoped_and_only_after_close(): void
    {
        $this->seed();
        $election = $this->election('open');
        $position = $election->positions()->create(['title' => 'Chairman', 'sort_order' => 0]);
        $ada = $position->candidates()->create(['name' => 'Ada Nominee']);
        $bola = $position->candidates()->create(['name' => 'Bola Kane']);
        $this->ballot($election, $position, $ada, 'voter-1');
        $this->ballot($election, $position, $ada, 'voter-2');
        $this->ballot($election, $position, $bola, 'voter-3');

        $oakAdmin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();
        $mapleAdmin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();
        Estate::query()->findOrFail(2)->forceFill(['elections_enabled' => true])->save();

        $open = $this->actingAs($oakAdmin)->get(route('app.elections.show', $election));
        $open->assertOk()
            ->assertSee('Ada Nominee')
            ->assertDontSee('Copy announcement')
            ->assertDontSee(ElectionResults::UMPIRE);
        $this->assertSame(2, $open->viewData('results')->first()['totals']->firstWhere('candidate.id', $ada->id)['votes']);

        $this->actingAs($mapleAdmin)
            ->get(route('app.elections.show', $election))
            ->assertForbidden();

        $election->close();
        foreach (['one@example.com', 'two@example.com', 'three@example.com'] as $email) {
            ElectionVoter::create([
                'election_id' => $election->id,
                'email' => $email,
                'voted_at' => now(),
                'receipt_code' => 'RCPT'.substr(md5($email), 0, 8),
            ]);
        }
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'waiting@example.com',
        ]);

        $closed = $this->actingAs($oakAdmin)->get(route('app.elections.show', $election));
        $closed->assertOk()
            ->assertSee('Copy announcement')
            ->assertSee('id="copy-election-announcement"', false)
            ->assertSee('Public results')
            ->assertSee(route('elections.public.results', $election->public_vote_token))
            ->assertSee('Chairman: Ada Nominee — 2 votes (margin 1)')
            ->assertSee('Turnout: 3 of 4 listed voters (75%)')
            ->assertSee(ElectionResults::UMPIRE);
        $this->assertStringNotContainsString('one@example.com', (string) $closed->viewData('announcement'));

        $this->actingAs($mapleAdmin)
            ->get(route('app.elections.show', $election))
            ->assertForbidden();
    }

    private function election(string $status): Election
    {
        return Election::create([
            'estate_id' => 1,
            'title' => 'EXCO results',
            'starts_at' => now()->subDay(),
            'ends_at' => $status === 'closed' ? now()->subHour() : now()->addDay(),
            'status' => $status,
            'public_vote_token' => str_repeat($status === 'closed' ? 'c' : 'o', 48),
            'public_vote_enabled' => true,
        ]);
    }

    private function ballot(Election $election, ElectionPosition $position, ElectionCandidate $candidate, string $key): void
    {
        ElectionBallot::create([
            'election_id' => $election->id,
            'election_position_id' => $position->id,
            'election_candidate_id' => $candidate->id,
            'voter_key' => hash('sha256', $key),
            'cast_at' => now(),
        ]);
    }
}
