@if (! ($summary['closed'] ?? false))
    <h2 class="section-heading">Results are published after the election closes.</h2>
    <p>This page will show turnout and the result for each position once voting has closed. No counts are available yet.</p>
@else
    <h2 class="section-heading">{{ $election->title }}</h2>
    <p>Closed: {{ $summary['close_label'] }}</p>
    <p>
        Turnout: {{ $summary['voted'] }} of {{ $summary['listed'] }} listed voters ({{ $summary['turnout'] }})
    </p>

    @forelse ($summary['positions'] as $position)
        <section class="result-position">
            <h3 class="section-heading">{{ $position['title'] }}</h3>
            <p>{{ $position['ballots'] }} {{ $position['ballots'] === 1 ? 'ballot' : 'ballots' }} for this position · {{ $summary['receipts'] }} {{ $summary['receipts'] === 1 ? 'receipt' : 'receipts' }}</p>

            @if ($position['state'] === 'tie')
                <p class="result-tie"><strong>Tie: result to be resolved</strong></p>
                <p>Tied candidates: {{ implode(', ', $position['tied_names']) }}. This result is resolved per election procedures.</p>
            @elseif ($position['state'] === 'winner' && $position['margin'] !== null)
                <p>Margin of victory: {{ $position['margin'] }} {{ $position['margin'] === 1 ? 'vote' : 'votes' }}</p>
            @endif

            @foreach ($position['candidates'] as $row)
                <article class="result-candidate {{ $row['leading'] ? 'result-winner' : '' }}" @if ($row['leading']) data-winner="1" @endif>
                    <x-candidate-photo :candidate="$row['candidate']" :size="56" />
                    <div class="result-candidate__meta">
                        <strong>{{ $row['candidate']->name }}</strong>
                        @if ($position['state'] === 'unopposed' && $row['leading'])
                            <span class="result-note">Elected unopposed</span>
                        @elseif ($row['leading'])
                            <span class="result-note">Winner</span>
                        @endif
                        <p>{{ $row['votes'] }} {{ $row['votes'] === 1 ? 'vote' : 'votes' }} · {{ $row['percentage'] }}</p>
                    </div>
                </article>
            @endforeach
        </section>
    @empty
        <p>No positions were on this ballot.</p>
    @endforelse
@endif
