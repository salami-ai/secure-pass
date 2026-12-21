<?php

namespace App\Support;

use App\Models\Election;
use App\Models\ElectionCandidate;
use App\Models\ElectionPosition;
use App\Models\ElectionVoter;

class ElectionResults
{
    public const UMPIRE = 'Pastor Akeem Salami, Electoral Umpire';

    /**
     * Totals for a closed election. An open election returns no counts.
     *
     * @return array<string, mixed>
     */
    public function summarize(Election $election): array
    {
        if (! $election->isClosed()) {
            return ['closed' => false];
        }

        $election->load([
            'positions' => fn ($query) => $query->withCount('ballots'),
            'positions.candidates' => fn ($query) => $query->withCount('ballots'),
        ]);

        $listed = ElectionVoter::query()->where('election_id', $election->id)->count();
        $voted = ElectionVoter::query()->where('election_id', $election->id)->whereNotNull('voted_at')->count();
        $receipts = ElectionVoter::query()->where('election_id', $election->id)->whereNotNull('receipt_code')->count();

        return [
            'closed' => true,
            'close_label' => $this->closeLabel($election),
            'listed' => $listed,
            'voted' => $voted,
            'turnout' => $this->percent($voted, $listed),
            'receipts' => $receipts,
            'positions' => $election->positions->map(fn (ElectionPosition $position) => $this->position($position))->all(),
        ];
    }

    public function announcement(Election $election): ?string
    {
        $summary = $this->summarize($election);

        if (! ($summary['closed'] ?? false) || ! filled($election->public_vote_token)) {
            return null;
        }

        $lines = [
            $election->title,
            'Closed: '.$summary['close_label'],
            'Turnout: '.$summary['voted'].' of '.$summary['listed'].' listed voters ('.$summary['turnout'].')',
            '',
        ];

        foreach ($summary['positions'] as $position) {
            $lines[] = $position['title'].': '.$this->outcomeLine($position);
        }

        $lines[] = '';
        $lines[] = 'Results: '.route('elections.public.results', ['token' => $election->public_vote_token]);
        $lines[] = '';
        $lines[] = self::UMPIRE;

        return implode("\n", $lines);
    }

    /**
     * @return array<string, mixed>
     */
    private function position(ElectionPosition $position): array
    {
        $candidates = $position->candidates
            ->sort(function (ElectionCandidate $left, ElectionCandidate $right) {
                $byVotes = ((int) $right->ballots_count) <=> ((int) $left->ballots_count);

                return $byVotes !== 0 ? $byVotes : strcasecmp($left->name, $right->name);
            })
            ->values();

        $ballots = (int) $position->ballots_count;
        $rows = $candidates->map(function (ElectionCandidate $candidate) use ($ballots) {
            $votes = (int) $candidate->ballots_count;

            return [
                'candidate' => $candidate,
                'votes' => $votes,
                'percentage' => $this->percent($votes, $ballots),
                'leading' => false,
            ];
        })->all();

        $max = $rows === [] ? 0 : max(array_column($rows, 'votes'));
        $leaderIndexes = [];

        foreach ($rows as $index => $row) {
            if ($row['votes'] === $max) {
                $leaderIndexes[] = $index;
            }
        }

        $state = 'empty';
        $margin = null;

        if (count($rows) === 1) {
            $state = 'unopposed';
            $rows[0]['leading'] = true;
        } elseif (count($leaderIndexes) > 1) {
            $state = 'tie';
        } elseif (count($leaderIndexes) === 1) {
            $state = 'winner';
            $rows[$leaderIndexes[0]]['leading'] = true;
            $runnerUp = null;

            foreach ($rows as $row) {
                if ($row['votes'] < $max) {
                    $runnerUp = $row['votes'];
                    break;
                }
            }

            $margin = $max - (int) $runnerUp;
        }

        $tiedNames = $state === 'tie'
            ? array_values(array_map(fn (int $index) => $rows[$index]['candidate']->name, $leaderIndexes))
            : [];
        sort($tiedNames, SORT_NATURAL | SORT_FLAG_CASE);

        return [
            'title' => $position->title,
            'ballots' => $ballots,
            'state' => $state,
            'margin' => $margin,
            'tied_names' => $tiedNames,
            'tied_votes' => $state === 'tie' ? $max : null,
            'candidates' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $position
     */
    private function outcomeLine(array $position): string
    {
        if ($position['state'] === 'tie') {
            $votes = (int) $position['tied_votes'];

            return 'Tie between '.$this->nameList($position['tied_names']).' ('.$votes.' '.$this->voteWord($votes).' each). Result to be resolved per election procedures.';
        }

        $leader = $position['candidates'][0] ?? null;

        if ($leader === null) {
            return 'No candidates';
        }

        $votes = (int) $leader['votes'];
        $name = $leader['candidate']->name;

        if ($position['state'] === 'unopposed') {
            return $name.' — elected unopposed, '.$votes.' '.$this->voteWord($votes);
        }

        return $name.' — '.$votes.' '.$this->voteWord($votes).' (margin '.$position['margin'].')';
    }

    /**
     * @param  list<string>  $names
     */
    private function nameList(array $names): string
    {
        $names = array_values($names);
        $count = count($names);

        if ($count <= 1) {
            return $names[0] ?? '';
        }

        if ($count === 2) {
            return $names[0].' and '.$names[1];
        }

        $last = array_pop($names);

        return implode(', ', $names).', and '.$last;
    }

    private function voteWord(int $votes): string
    {
        return $votes === 1 ? 'vote' : 'votes';
    }

    private function closeLabel(Election $election): string
    {
        $end = $election->ends_at->timezone('Africa/Lagos')->format('M j, Y g:i A');

        if ($election->ends_at->isFuture()) {
            return 'before the scheduled end of '.$end;
        }

        return $end;
    }

    private function percent(int $part, int $whole): string
    {
        if ($whole <= 0) {
            return '0%';
        }

        $text = number_format(round(($part / $whole) * 100, 1), 1, '.', '');

        if (str_ends_with($text, '.0')) {
            $text = substr($text, 0, -2);
        }

        return $text.'%';
    }
}
