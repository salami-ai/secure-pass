<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Election;
use App\Models\ElectionCandidate;
use App\Models\ElectionNomination;
use App\Models\ElectionPosition;
use App\Models\Estate;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\CandidatePhoto;
use App\Support\ElectionResults;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ElectionController extends Controller
{
    public function index(Request $request): View
    {
        $estate = $this->managedEstate($request);

        $elections = Election::query()
            ->where('estate_id', $estate->id)
            ->withCount('positions')
            ->latest()
            ->paginate(12);

        return view('app.elections.index', compact('estate', 'elections'));
    }

    public function create(Request $request): View
    {
        $estate = $this->managedEstate($request);

        return view('app.elections.create', compact('estate'));
    }

    public function store(Request $request): RedirectResponse
    {
        $estate = $this->managedEstate($request);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'positions' => ['required', 'string', 'max:2000'],
        ]);

        $positions = collect(preg_split('/\r\n|\r|\n/', $validated['positions']))
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->unique()
            ->values();

        abort_unless($positions->isNotEmpty(), 422, 'Add at least one EXCO position.');

        $election = Election::create([
            'estate_id' => $estate->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'],
            'status' => 'draft',
        ]);

        foreach ($positions as $index => $title) {
            $election->positions()->create([
                'title' => $title,
                'sort_order' => $index,
            ]);
        }

        return redirect()
            ->route('app.elections.show', $election)
            ->with('status', 'Election created. Add candidates, then open voting.');
    }

    public function show(Request $request, Election $election): View
    {
        $this->authorizeElection($request, $election);
        $election->closeIfElapsed();
        $election->load([
            'positions.candidates.votes',
            'positions.candidates.ballots',
            'positions.votes',
            'positions.ballots',
        ]);

        $residents = User::query()
            ->where('estate_id', $election->estate_id)
            ->where('role', 'resident')
            ->orderBy('name')
            ->get(['id', 'name', 'unit_number']);

        $nominations = ElectionNomination::query()
            ->where('estate_id', $election->estate_id)
            ->where('status', 'accepted')
            ->orderBy('position')
            ->orderBy('nominee_name')
            ->get();

        $results = $election->positions->map(function (ElectionPosition $position) use ($election) {
            return [
                'position' => $position,
                'totals' => $position->candidates->map(fn (ElectionCandidate $candidate) => [
                    'candidate' => $candidate,
                    'votes' => $election->usesEmailVoting()
                        ? $candidate->ballots->count()
                        : $candidate->votes->count() + $candidate->ballots->count(),
                ])->sortByDesc('votes')->values(),
                'ballots' => $election->usesEmailVoting()
                    ? $position->ballots->count()
                    : $position->votes->count() + $position->ballots->count(),
            ];
        });

        $voters = $election->voters()->orderBy('email')->paginate(25, ['*'], 'voters_page')->withQueryString();
        $voteUrl = $election->public_vote_enabled && $election->public_vote_token
            ? route('elections.public.show', ['token' => $election->public_vote_token])
            : null;
        $resultsUrl = filled($election->public_vote_token)
            ? route('elections.public.results', ['token' => $election->public_vote_token])
            : null;
        $announcement = $election->isClosed()
            ? app(ElectionResults::class)->announcement($election)
            : null;

        return view('app.elections.show', [
            'election' => $election,
            'residents' => $residents,
            'nominations' => $nominations,
            'results' => $results,
            'voters' => $voters,
            'voteUrl' => $voteUrl,
            'resultsUrl' => $resultsUrl,
            'announcement' => $announcement,
        ]);
    }

    public function open(Request $request, Election $election): RedirectResponse
    {
        $this->authorizeElection($request, $election);

        $election->openForVoting();

        return back()->with('status', 'Voting is open.');
    }

    public function close(Request $request, Election $election): RedirectResponse
    {
        $this->authorizeElection($request, $election);

        $election->close();

        return back()->with('status', 'Election closed.');
    }

    public function storeCandidate(Request $request, Election $election): RedirectResponse
    {
        $this->authorizeElection($request, $election);
        abort_unless($election->isDraft(), 403, 'Candidates can only be added while the election is in draft.');

        $validated = $request->validate([
            'nomination_id' => ['nullable', 'integer'],
            'election_position_id' => ['required_without:nomination_id', 'nullable', 'integer'],
            'user_id' => ['nullable', 'exists:users,id'],
            'name' => ['nullable', 'string', 'max:120'],
            'manifesto' => ['nullable', 'string', 'max:2000'],
        ]);

        if (filled($validated['nomination_id'] ?? null)) {
            return $this->storeNominatedCandidate($election, (int) $validated['nomination_id']);
        }

        $position = $election->positions()->whereKey($validated['election_position_id'])->firstOrFail();
        $resident = null;

        if (filled($validated['user_id'] ?? null)) {
            $resident = User::query()
                ->where('estate_id', $election->estate_id)
                ->where('role', 'resident')
                ->whereKey($validated['user_id'])
                ->firstOrFail();
        }

        $name = $resident?->name ?: trim((string) ($validated['name'] ?? ''));
        abort_unless($name !== '', 422, 'Choose a resident or enter a candidate name.');

        $position->candidates()->create([
            'user_id' => $resident?->id,
            'name' => $name,
            'manifesto' => $validated['manifesto'] ?? null,
        ]);

        return back()->with('status', $name.' added as a candidate.');
    }

    private function storeNominatedCandidate(Election $election, int $nominationId): RedirectResponse
    {
        $nomination = ElectionNomination::query()
            ->whereKey($nominationId)
            ->where('estate_id', $election->estate_id)
            ->where('status', 'accepted')
            ->first();

        abort_unless($nomination, 422, 'Choose an approved nominee from this estate.');

        $election->loadMissing('positions');
        $position = $this->positionForNomination($election, $nomination);
        abort_unless(
            $position,
            422,
            'Add a '.$nomination->positionLabel().' position before adding this nominee.'
        );

        $alreadyAdded = $position->candidates()
            ->whereRaw('LOWER(name) = ?', [strtolower($nomination->nominee_name)])
            ->exists();

        if ($alreadyAdded) {
            return back()->with(
                'error',
                $nomination->nominee_name.' is already a candidate for '.$position->title.'.'
            );
        }

        $position->candidates()->create([
            'name' => $nomination->nominee_name,
            'manifesto' => $nomination->manifesto,
        ]);

        return back()->with('status', $nomination->nominee_name.' added as a candidate for '.$position->title.'.');
    }

    public function destroyCandidate(Request $request, Election $election, ElectionCandidate $candidate, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeCandidateChange($request, $election, $candidate);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
            'confirm' => ['accepted'],
        ]);

        if ($candidate->ballots()->exists() || $candidate->votes()->exists()) {
            return back()->with('error', $candidate->name.' cannot be removed because a ballot has already been recorded.');
        }

        $position = $candidate->position;
        $name = $candidate->name;
        $reason = trim($validated['reason']);

        $nomination = $this->acceptedNominationFor($election, $position, $name);
        $nomination?->decline($request->user(), $reason);

        $candidate->delete();

        $audit->record(
            $request->user(),
            'election.candidate_removed',
            $name.' was removed from '.$position->title.'. Reason: '.$reason,
            $election->estate_id,
            $election,
            [
                'candidate' => ['from' => $name, 'to' => null],
                'position' => ['from' => $position->title, 'to' => null],
                'reason' => ['from' => null, 'to' => $reason],
            ],
        );

        $message = $name.' was removed from '.$position->title.'.';
        if ($nomination) {
            $message .= ' The nomination is marked declined.';
        }

        return back()->with('status', $message);
    }

    public function updateCandidatePhoto(Request $request, Election $election, ElectionCandidate $candidate): RedirectResponse
    {
        $this->authorizeCandidateChange($request, $election, $candidate);

        $validated = $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        try {
            $path = CandidatePhoto::store($validated['photo']);
        } catch (Throwable) {
            return back()->withErrors([
                'photo' => 'That image could not be read. Upload a JPG, PNG, or WebP photo under 2 MB.',
            ]);
        }

        $previous = $candidate->photo_path;
        $candidate->update(['photo_path' => $path]);

        if ($previous !== $path) {
            CandidatePhoto::delete($previous);
        }

        return back()->with('status', 'Candidate photo saved.');
    }

    public function destroyCandidatePhoto(Request $request, Election $election, ElectionCandidate $candidate): RedirectResponse
    {
        $this->authorizeCandidateChange($request, $election, $candidate);

        CandidatePhoto::delete($candidate->photo_path);
        $candidate->update(['photo_path' => null]);

        return back()->with('status', 'Candidate photo removed.');
    }

    private function positionForNomination(Election $election, ElectionNomination $nomination): ?ElectionPosition
    {
        $labels = array_unique([
            strtolower($nomination->positionLabel()),
            strtolower(str_replace('_', ' ', (string) $nomination->position)),
        ]);

        return $election->positions->first(function (ElectionPosition $position) use ($labels) {
            return in_array(strtolower(trim($position->title)), $labels, true);
        });
    }

    private function managedEstate(Request $request): Estate
    {
        $user = $request->user();
        abort_unless($user?->isEstateAdmin() && $user->estate_id, 403);

        return $user->estate;
    }

    private function authorizeElection(Request $request, Election $election): void
    {
        $estate = $this->managedEstate($request);
        abort_unless((int) $election->estate_id === (int) $estate->id, 403);
    }

    private function authorizeCandidateChange(Request $request, Election $election, ElectionCandidate $candidate): void
    {
        $this->authorizeElection($request, $election);
        abort_unless(
            $election->positions()->whereKey($candidate->election_position_id)->exists(),
            404
        );
        abort_unless($election->isDraft(), 403, 'Candidates can only be changed while the election is in draft.');
    }

    private function acceptedNominationFor(Election $election, ElectionPosition $position, string $name): ?ElectionNomination
    {
        $election->loadMissing('positions');

        return ElectionNomination::query()
            ->where('estate_id', $election->estate_id)
            ->where('status', 'accepted')
            ->whereRaw('LOWER(nominee_name) = ?', [strtolower($name)])
            ->get()
            ->first(fn (ElectionNomination $nomination) => $this->positionForNomination($election, $nomination)?->is($position));
    }
}
