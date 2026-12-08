<?php

namespace App\Http\Controllers;

use App\Mail\ElectionVoteReceiptMail;
use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionVoter;
use App\Services\PublicElectionVoting;
use App\Support\AuditLogger;
use App\Support\ElectionBallotKey;
use App\Support\ElectionReceiptCode;
use App\Support\ElectionResults;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class PublicElectionVoteController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $election = $this->election($token);
        $expired = $this->expireIfIdle($election);

        if (! $election->isOpen()) {
            return $this->renderVote($election, 'closed');
        }

        if ($expired) {
            session()->flash('vote_notice', PublicElectionVoting::EXPIRED);
        }

        $email = $this->verifiedEmail($election);

        if ($email) {
            $voter = $this->listedVoter($election, $email);

            if (! $voter) {
                session()->forget($this->verifiedKey($election));
            } elseif ($this->alreadyVoted($election, $voter, $email)) {
                return $this->renderVote($election, 'voted', [
                    'receiptCode' => $voter->receipt_code,
                    'recordedAt' => $this->recordedAt($voter),
                ]);
            } else {
                $election->load('positions.candidates');

                return $this->renderVote($election, 'ballot');
            }
        }

        $pending = session($this->pendingKey($election));

        return $this->renderVote($election, is_string($pending) && $pending !== '' ? 'code' : 'email', [
            'pendingEmail' => is_string($pending) ? $pending : '',
        ]);
    }

    public function signOut(string $token): RedirectResponse
    {
        $election = $this->election($token);
        $this->clearVoterSession($election);

        return redirect()
            ->route('elections.public.show', ['token' => $token])
            ->header('Cache-Control', 'no-store, private');
    }

    public function requestCode(Request $request, string $token, PublicElectionVoting $voting): RedirectResponse
    {
        $election = $this->election($token);

        if (! $election->isOpen()) {
            return redirect()->route('elections.public.show', ['token' => $token]);
        }

        $this->expireIfIdle($election);
        $result = $voting->requestCode($election, (string) $request->input('email', ''), (string) $request->ip());

        if ($result === 'invalid') {
            return back()
                ->withErrors(['email' => 'Enter a valid email address.'])
                ->withInput();
        }

        if ($result === 'wait') {
            return back()->with('vote_notice', PublicElectionVoting::WAIT);
        }

        if ($result === 'failed') {
            return back()
                ->with('vote_error', PublicElectionVoting::FAILED)
                ->withInput();
        }

        if ($result === 'voted') {
            $this->clearVoterSession($election);

            return redirect()
                ->route('elections.public.show', ['token' => $token])
                ->with('vote_error', PublicElectionVoting::ALREADY)
                ->header('Cache-Control', 'no-store, private');
        }

        session()->forget($this->verifiedKey($election));
        session()->put($this->pendingKey($election), ElectionBallotKey::normalize((string) $request->input('email')));
        $this->touchSession($election);

        return redirect()
            ->route('elections.public.show', ['token' => $token])
            ->with('vote_notice', PublicElectionVoting::NOTICE);
    }

    public function verify(Request $request, string $token, PublicElectionVoting $voting): RedirectResponse
    {
        $election = $this->election($token);

        if (! $election->isOpen()) {
            return redirect()->route('elections.public.show', ['token' => $token]);
        }

        if ($this->expireIfIdle($election)) {
            return redirect()
                ->route('elections.public.show', ['token' => $token])
                ->with('vote_notice', PublicElectionVoting::EXPIRED);
        }

        $email = session($this->pendingKey($election));
        $code = trim((string) $request->input('code', ''));

        if (! is_string($email) || $email === '' || ! $voting->verify($election, $email, $code)) {
            return back()->with('vote_error', PublicElectionVoting::INVALID);
        }

        $request->session()->regenerate();
        session()->forget($this->pendingKey($election));
        session()->put($this->verifiedKey($election), $email);
        $this->touchSession($election);

        return redirect()->route('elections.public.show', ['token' => $token]);
    }

    public function cast(Request $request, string $token, AuditLogger $audit): RedirectResponse
    {
        $election = $this->election($token);

        if (! $election->isOpen()) {
            return redirect()->route('elections.public.show', ['token' => $token]);
        }

        if ($this->expireIfIdle($election)) {
            return redirect()
                ->route('elections.public.show', ['token' => $token])
                ->with('vote_notice', PublicElectionVoting::EXPIRED);
        }

        $email = $this->verifiedEmail($election);

        if (! $email) {
            return redirect()->route('elections.public.show', ['token' => $token]);
        }

        $voter = $this->listedVoter($election, $email);

        if (! $voter) {
            session()->forget($this->verifiedKey($election));

            return redirect()
                ->route('elections.public.show', ['token' => $token])
                ->with('vote_error', 'This voting session is no longer valid.');
        }

        $election->load('positions.candidates');
        $positionIds = $election->positions->pluck('id')->all();
        $validated = $request->validate([
            'confirm' => ['accepted'],
            'choices' => ['required', 'array'],
            'choices.*' => ['required', 'integer'],
        ], [
            'confirm.accepted' => 'Confirm that this ballot cannot be changed.',
        ]);

        foreach ($positionIds as $positionId) {
            abort_unless(isset($validated['choices'][$positionId]), 422, 'Select a candidate for every position.');
        }

        $key = ElectionBallotKey::for($election, $email);
        $recorded = false;

        try {
            $recorded = DB::transaction(function () use ($election, $validated, $key, $voter): bool {
                $locked = ElectionVoter::query()->whereKey($voter->id)->lockForUpdate()->first();

                if (! $locked || $locked->voted_at !== null || $this->ballotExists($election, $key)) {
                    if ($locked && $locked->voted_at === null && $this->ballotExists($election, $key)) {
                        $locked->forceFill([
                            'voted_at' => now(),
                            'receipt_code' => $locked->receipt_code ?: ElectionReceiptCode::issue($election->id),
                        ])->save();
                    }

                    return false;
                }

                foreach ($election->positions as $position) {
                    $candidateId = (int) $validated['choices'][$position->id];
                    abort_unless(
                        $position->candidates->contains('id', $candidateId),
                        422,
                        'Invalid candidate for '.$position->title.'.'
                    );

                    ElectionBallot::query()->create([
                        'election_id' => $election->id,
                        'election_position_id' => $position->id,
                        'election_candidate_id' => $candidateId,
                        'voter_key' => $key,
                        'cast_at' => now(),
                    ]);
                }

                $locked->forceFill([
                    'voted_at' => now(),
                    'receipt_code' => ElectionReceiptCode::issue($election->id),
                ])->save();

                return true;
            });
        } catch (UniqueConstraintViolationException) {
            $recorded = false;
        }

        if (! $recorded) {
            return redirect()
                ->route('elections.public.show', ['token' => $token])
                ->with('vote_notice', 'You have already voted.');
        }

        $audit->record(
            null,
            'election.vote_cast',
            'A voter cast a ballot',
            $election->estate_id,
            $election,
            [],
            'Election voter',
        );

        $voter->refresh();
        $this->sendReceipt($election, $voter);

        return redirect()
            ->route('elections.public.show', ['token' => $token])
            ->with('vote_notice', 'Your ballot has been recorded.');
    }

    public function results(string $token, ElectionResults $results): View
    {
        $election = $this->publishedElection($token);

        return view('elections.public-results', [
            'election' => $election,
            'summary' => $results->summarize($election),
        ]);
    }

    public function printResults(string $token, ElectionResults $results): View
    {
        $election = $this->publishedElection($token);

        return view('elections.public-results-print', [
            'election' => $election,
            'summary' => $results->summarize($election),
        ]);
    }

    public function receipts(string $token): View
    {
        $election = $this->publishedElection($token);
        $published = $election->isClosed();

        return view('elections.public-receipts', [
            'election' => $election,
            'published' => $published,
            'total' => $published ? $this->voteTotal($election) : 0,
            'codes' => $published ? $this->receiptCodes($election) : collect(),
            'result' => session('receipt_result'),
            'query' => session('receipt_query', ''),
        ]);
    }

    public function checkReceipt(Request $request, string $token): RedirectResponse
    {
        $election = $this->publishedElection($token);

        if (! $election->isClosed()) {
            return redirect()
                ->route('elections.public.receipts', ['token' => $token])
                ->with('vote_notice', 'Receipts are published after the election closes.');
        }

        $code = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $request->input('receipt', ''))) ?? '';
        $found = $code !== '' && ElectionVoter::query()
            ->where('election_id', $election->id)
            ->where('receipt_code', $code)
            ->exists();

        return redirect()
            ->route('elections.public.receipts', ['token' => $token])
            ->with('receipt_result', $found ? 'counted' : 'not_found')
            ->with('receipt_query', $code);
    }

    private function sendReceipt(Election $election, ElectionVoter $voter): void
    {
        if (! filled($voter->receipt_code) || $voter->voted_at === null) {
            return;
        }

        try {
            Mail::to($voter->email)->send(new ElectionVoteReceiptMail(
                $election->title,
                $this->recordedAt($voter),
                $voter->receipt_code,
            ));
        } catch (Throwable $exception) {
            Log::error('Election vote receipt email failed.', [
                'election_id' => $election->id,
                'exception' => $exception::class,
            ]);
        }
    }

    private function recordedAt(ElectionVoter $voter): string
    {
        return $voter->voted_at?->timezone('Africa/Lagos')->format('M j, Y g:i A') ?? '';
    }

    private function publishedElection(string $token): Election
    {
        return Election::query()
            ->with('estate')
            ->where('public_vote_token', $token)
            ->firstOrFail();
    }

    private function voteTotal(Election $election): int
    {
        return ElectionVoter::query()
            ->where('election_id', $election->id)
            ->whereNotNull('voted_at')
            ->count();
    }

    /**
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function receiptCodes(Election $election)
    {
        return ElectionVoter::query()
            ->where('election_id', $election->id)
            ->whereNotNull('receipt_code')
            ->orderBy('receipt_code')
            ->pluck('receipt_code');
    }

    private function election(string $token): Election
    {
        return Election::query()
            ->with('estate')
            ->where('public_vote_token', $token)
            ->where('public_vote_enabled', true)
            ->firstOrFail();
    }

    private function listedVoter(Election $election, string $email): ?ElectionVoter
    {
        return ElectionVoter::query()
            ->where('election_id', $election->id)
            ->where('email', $email)
            ->first();
    }

    private function alreadyVoted(Election $election, ElectionVoter $voter, string $email): bool
    {
        return $voter->voted_at !== null || $this->ballotExists($election, ElectionBallotKey::for($election, $email));
    }

    private function ballotExists(Election $election, string $key): bool
    {
        return ElectionBallot::query()
            ->where('election_id', $election->id)
            ->where('voter_key', $key)
            ->exists();
    }

    private function verifiedEmail(Election $election): ?string
    {
        $email = session($this->verifiedKey($election));

        return is_string($email) && $email !== '' ? ElectionBallotKey::normalize($email) : null;
    }

    private function pendingKey(Election $election): string
    {
        return 'public_vote_pending.'.$election->id;
    }

    private function verifiedKey(Election $election): string
    {
        return 'public_vote.'.$election->id;
    }

    private function activityKey(Election $election): string
    {
        return 'public_vote_activity.'.$election->id;
    }

    private function idleSeconds(): int
    {
        return max(1, (int) config('election.voter_idle_minutes', 5)) * 60;
    }

    private function expireIfIdle(Election $election): bool
    {
        $hasVoter = session()->has($this->verifiedKey($election)) || session()->has($this->pendingKey($election));
        $seen = session($this->activityKey($election));

        if (! $hasVoter || ! is_numeric($seen)) {
            return false;
        }

        if (now()->timestamp - (int) $seen < $this->idleSeconds()) {
            return false;
        }

        $this->clearVoterSession($election);

        return true;
    }

    private function touchSession(Election $election): void
    {
        session()->put($this->activityKey($election), now()->timestamp);
    }

    private function clearVoterSession(Election $election): void
    {
        session()->forget([
            $this->verifiedKey($election),
            $this->pendingKey($election),
            $this->activityKey($election),
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function renderVote(Election $election, string $step, array $extra = []): Response
    {
        if (in_array($step, ['code', 'ballot', 'voted'], true)) {
            $this->touchSession($election);
        }

        return response(view('elections.public-vote', array_merge([
            'election' => $election,
            'step' => $step,
            'idleMinutes' => (int) config('election.voter_idle_minutes', 5),
        ], $extra)))->header('Cache-Control', 'no-store, private');
    }
}
