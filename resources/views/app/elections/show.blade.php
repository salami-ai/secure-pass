@extends('layouts.admin')

@section('title', $election->title.' — Secure Pass')
@section('heading', $election->title)

@section('content')
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm text-slate-400">
                {{ $election->starts_at->format('M j, Y g:i A') }} – {{ $election->ends_at->format('M j, Y g:i A') }}
                • {{ str($election->status)->headline() }}
            </p>
            @if ($election->description)
                <p class="mt-2 text-sm text-slate-300">{{ $election->description }}</p>
            @endif
        </div>
        <div class="admin-actions">
            @if ($election->isDraft())
                <form method="POST" action="{{ route('app.elections.open', $election) }}">
                    @csrf
                    <button type="submit" class="btn-primary">Open voting</button>
                </form>
            @elseif ($election->status === 'open')
                <form method="POST" action="{{ route('app.elections.close', $election) }}">
                    @csrf
                    <button type="submit" class="btn-secondary">Close election</button>
                </form>
            @endif
        </div>
    </div>

    @if ($election->isDraft())
        <section class="glass-card mb-6 p-5">
            <h2 class="section-heading mb-4">Add candidate</h2>
            <form method="POST" action="{{ route('app.elections.candidates.store', $election) }}" class="contact-form admin-filters">
                @csrf
                <label>
                    <span>Approved nominee</span>
                    <select name="nomination_id">
                        <option value="">Select an approved nominee</option>
                        @foreach ($nominations as $nomination)
                            <option value="{{ $nomination->id }}">
                                {{ $nomination->nominee_name }} — {{ $nomination->positionLabel() }}@if ($nomination->nominee_unit) ({{ $nomination->nominee_unit }})@endif
                            </option>
                        @endforeach
                    </select>
                    @if ($nominations->isEmpty())
                        <span class="text-sm text-slate-400">No approved nominees for this estate yet.</span>
                    @endif
                </label>
                <label>
                    <span>Position</span>
                    <select name="election_position_id">
                        @foreach ($election->positions as $position)
                            <option value="{{ $position->id }}">{{ $position->title }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Resident</span>
                    <select name="user_id">
                        <option value="">External / type a name</option>
                        @foreach ($residents as $resident)
                            <option value="{{ $resident->id }}">{{ $resident->name }}@if ($resident->unit_number) ({{ $resident->unit_number }}) @endif</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Name (if not a resident)</span>
                    <input type="text" name="name">
                </label>
                <label class="contact-form__full">
                    <span>Manifesto</span>
                    <textarea name="manifesto" rows="2"></textarea>
                </label>
                <div class="admin-filters__actions">
                    <button type="submit" class="btn-primary">Add candidate</button>
                </div>
            </form>
        </section>
    @endif

    @foreach ($results as $row)
        <section class="glass-card mb-4 p-5">
            <h2 class="section-heading">{{ $row['position']->title }}</h2>
            <p class="mt-1 text-sm text-slate-400">{{ $row['ballots'] }} ballot{{ $row['ballots'] === 1 ? '' : 's' }}</p>
            <div class="admin-table-wrap mt-4">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Candidate</th>
                            <th>Votes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($row['totals'] as $total)
                            <tr>
                                <td>
                                    {{ $total['candidate']->name }}
                                    @if ($total['candidate']->manifesto)
                                        <div class="text-xs text-slate-500">{{ $total['candidate']->manifesto }}</div>
                                    @endif
                                </td>
                                <td>{{ $total['votes'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2">No candidates yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
@endsection
