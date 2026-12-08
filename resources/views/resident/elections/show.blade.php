@extends('layouts.admin')

@section('title', $election->title.' — Secure Pass')
@section('heading', $election->title)

@section('content')
    <p class="mb-4 text-sm text-slate-400">
        {{ $election->starts_at->format('M j, Y g:i A') }} – {{ $election->ends_at->format('M j, Y g:i A') }}
        • {{ str($election->status)->headline() }}
    </p>

    @if ($election->usesEmailVoting())
        <section class="glass-card p-5">
            <h2 class="section-heading">Use the email voting link</h2>
            <p class="mt-2 text-sm text-slate-300">This election uses an email voting link. Ask your estate admin for that temporary link. You cannot cast a ballot from this page.</p>
        </section>
    @elseif ($election->isOpen())
        <form method="POST" action="{{ route('resident.elections.vote', $election) }}" class="space-y-4">
            @csrf
            @foreach ($election->positions as $position)
                <section class="glass-card p-5">
                    <h2 class="section-heading">{{ $position->title }}</h2>
                    <div class="mt-4 space-y-3">
                        @foreach ($position->candidates as $candidate)
                            <label class="auth-check" style="align-items:center;">
                                <input
                                    type="radio"
                                    name="choices[{{ $position->id }}]"
                                    value="{{ $candidate->id }}"
                                    @checked(old('choices.'.$position->id, optional($votes->get($position->id))->election_candidate_id) == $candidate->id)
                                    required
                                >
                                <x-candidate-photo :candidate="$candidate" :size="64" />
                                <span style="min-width:0;flex:1;">
                                    {{ $candidate->name }}
                                    @if ($candidate->manifesto)
                                        <span class="block text-sm text-slate-400">{{ $candidate->manifesto }}</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                </section>
            @endforeach
            <button type="submit" class="btn-primary">Cast ballot</button>
        </form>
    @else
        <section class="glass-card p-5">
            <p class="text-sm text-slate-300">
                @if ($votes->isNotEmpty())
                    Your ballot was recorded. Results are published to estate admin when voting closes.
                @else
                    This election is not open for voting.
                @endif
            </p>
        </section>
    @endif
@endsection
