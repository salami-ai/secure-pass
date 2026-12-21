<?php

namespace App\Http\Controllers\Resident;

use App\Http\Controllers\Controller;
use App\Models\Election;
use App\Models\ElectionVote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ElectionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->isResident() && $user->estate_id, 403);

        $elections = Election::query()
            ->where('estate_id', $user->estate_id)
            ->whereIn('status', ['open', 'closed'])
            ->latest()
            ->paginate(12);

        return view('resident.elections.index', compact('elections'));
    }

    public function show(Request $request, Election $election): View
    {
        $user = $this->authorizeVoter($request, $election);
        $election->closeIfElapsed();
        $election->load(['positions.candidates']);

        $votes = ElectionVote::query()
            ->where('election_id', $election->id)
            ->where('voter_user_id', $user->id)
            ->get()
            ->keyBy('election_position_id');

        return view('resident.elections.show', compact('election', 'votes'));
    }

    public function vote(Request $request, Election $election): RedirectResponse
    {
        $user = $this->authorizeVoter($request, $election);

        if ($election->usesEmailVoting()) {
            return redirect()
                ->route('resident.elections.show', $election)
                ->with('error', 'This election uses an email voting link. Ask your estate admin for that temporary link.');
        }

        abort_unless($election->isOpen(), 403, 'This election is not open for voting.');

        $election->load('positions.candidates');
        $positionIds = $election->positions->pluck('id')->all();

        $validated = $request->validate([
            'choices' => ['required', 'array'],
            'choices.*' => ['required', 'integer', 'exists:election_candidates,id'],
        ]);

        foreach ($positionIds as $positionId) {
            abort_unless(isset($validated['choices'][$positionId]), 422, 'Select a candidate for every position.');
        }

        DB::transaction(function () use ($election, $user, $validated): void {
            foreach ($election->positions as $position) {
                $candidateId = (int) $validated['choices'][$position->id];
                abort_unless(
                    $position->candidates->contains('id', $candidateId),
                    422,
                    'Invalid candidate for '.$position->title.'.'
                );

                ElectionVote::query()->updateOrCreate(
                    [
                        'election_position_id' => $position->id,
                        'voter_user_id' => $user->id,
                    ],
                    [
                        'election_id' => $election->id,
                        'election_candidate_id' => $candidateId,
                        'cast_at' => now(),
                    ]
                );
            }
        });

        return back()->with('status', 'Your ballot has been recorded.');
    }

    private function authorizeVoter(Request $request, Election $election)
    {
        $user = $request->user();
        abort_unless($user?->isResident() && (int) $user->estate_id === (int) $election->estate_id, 403);

        return $user;
    }
}
