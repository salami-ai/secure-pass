<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Election;
use App\Models\ElectionVoter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ElectionVoterController extends Controller
{
    public function updateLink(Request $request, Election $election): RedirectResponse
    {
        $this->authorizeElection($request, $election);

        $action = (string) $request->input('action');

        if ($action === 'disable') {
            $election->forceFill(['public_vote_enabled' => false])->save();

            return back()->with('status', 'Voting link disabled.');
        }

        if (! in_array($action, ['generate', 'enable'], true)) {
            abort(422, 'Choose whether to generate or disable the voting link.');
        }

        $token = $action === 'enable' && filled($election->public_vote_token)
            ? $election->public_vote_token
            : Str::random(48);

        $election->forceFill([
            'public_vote_token' => $token,
            'public_vote_enabled' => true,
        ])->save();

        return back()->with('status', $action === 'enable' ? 'Voting link enabled.' : 'Voting link is ready.');
    }

    public function store(Request $request, Election $election): RedirectResponse
    {
        $this->authorizeElection($request, $election);

        $request->validate([
            'emails' => ['nullable', 'string', 'max:200000'],
            'voters_file' => ['nullable', 'file', 'max:512'],
        ]);

        $raw = (string) $request->input('emails', '');

        if ($request->hasFile('voters_file')) {
            $raw .= "\n".(string) file_get_contents($request->file('voters_file')->getRealPath());
        }

        $emails = $this->emailsFrom($raw);

        if ($emails === []) {
            return back()->with('error', 'Add at least one email address.');
        }

        $saved = 0;

        foreach ($emails as $email) {
            $voter = ElectionVoter::query()->firstOrCreate(
                [
                    'election_id' => $election->id,
                    'email' => $email,
                ]
            );

            if ($voter->wasRecentlyCreated) {
                $saved++;
            }
        }

        return back()->with('status', 'Saved '.$saved.' voter '.($saved === 1 ? 'email' : 'emails').'.');
    }

    public function destroy(Request $request, Election $election, ElectionVoter $voter): RedirectResponse
    {
        $this->authorizeElection($request, $election);
        abort_unless((int) $voter->election_id === (int) $election->id, 404);

        $voter->delete();

        return back()->with('status', 'Voter removed from the list.');
    }

    /**
     * @return list<string>
     */
    private function emailsFrom(string $raw): array
    {
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $emails = [];

        foreach (preg_split('/\r\n|\r|\n/', $raw) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || strcasecmp($line, 'email') === 0 || str_starts_with(strtolower($line), 'email,')) {
                continue;
            }

            foreach (str_getcsv($line) ?: [$line] as $cell) {
                foreach (preg_split('/[\s;]+/', (string) $cell) ?: [] as $piece) {
                    $email = strtolower(trim($piece, " \t\"'<>"));
                    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $emails[$email] = $email;
                    }
                }
            }
        }

        return array_slice(array_values($emails), 0, 2000);
    }

    private function authorizeElection(Request $request, Election $election): void
    {
        $user = $request->user();
        abort_unless($user?->isEstateAdmin() && $user->estate_id, 403);
        abort_unless((int) $election->estate_id === (int) $user->estate_id, 403);
    }
}
