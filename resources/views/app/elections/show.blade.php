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

    @if ($election->isClosed() && $resultsUrl && $announcement)
        <section class="glass-card mb-6 p-5">
            <h2 class="section-heading mb-3">Published results</h2>
            <div class="admin-actions">
                <a href="{{ $resultsUrl }}" class="btn-secondary">Public results</a>
                <a href="{{ route('elections.public.receipts', ['token' => $election->public_vote_token]) }}" class="btn-secondary">Receipt list</a>
                <a href="{{ route('elections.public.results.print', ['token' => $election->public_vote_token]) }}" class="btn-secondary">Printable sheet</a>
            </div>
            <h2 class="section-heading mb-3" style="margin-top:1.5rem;">WhatsApp announcement</h2>
            <textarea id="election-announcement" readonly rows="12" class="w-full">{{ $announcement }}</textarea>
            <div class="admin-actions mt-3">
                <button type="button" class="btn-primary" id="copy-election-announcement">Copy announcement</button>
            </div>
            <script>
                document.getElementById('copy-election-announcement').addEventListener('click', function () {
                    var area = document.getElementById('election-announcement');
                    var button = this;
                    var text = area.value;

                    function done() {
                        button.textContent = 'Copied';
                    }

                    function fallback() {
                        area.focus();
                        area.select();
                        document.execCommand('copy');
                        done();
                    }

                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(text).then(done).catch(fallback);
                    } else {
                        fallback();
                    }
                });
            </script>
        </section>
    @endif

    <section class="glass-card mb-6 p-5">
        <h2 class="section-heading mb-3">Email voting link</h2>
        <p class="text-sm text-slate-400">Only addresses on this election’s list can vote, and a submitted ballot cannot be changed. The link works while voting is open and inside the start and end times. Once a link exists, signed-in residents cannot vote from their account, and the results count only these email ballots.</p>
        @if ($voteUrl)
            <p class="mt-3 break-all text-sm"><a href="{{ $voteUrl }}">{{ $voteUrl }}</a></p>
        @else
            <p class="mt-3 text-sm text-slate-300">No active voting link yet.</p>
        @endif
        <div class="admin-actions mt-4">
            <form method="POST" action="{{ route('app.elections.vote-link', $election) }}">
                @csrf
                <input type="hidden" name="action" value="generate">
                <button type="submit" class="btn-primary">{{ $election->public_vote_token ? 'Regenerate link' : 'Create link' }}</button>
            </form>
            @if ($election->public_vote_token && ! $election->public_vote_enabled)
                <form method="POST" action="{{ route('app.elections.vote-link', $election) }}">
                    @csrf
                    <input type="hidden" name="action" value="enable">
                    <button type="submit" class="btn-secondary">Enable link</button>
                </form>
            @endif
            @if ($election->public_vote_enabled)
                <form method="POST" action="{{ route('app.elections.vote-link', $election) }}">
                    @csrf
                    <input type="hidden" name="action" value="disable">
                    <button type="submit" class="btn-secondary">Disable link</button>
                </form>
            @endif
        </div>

        <form method="POST" action="{{ route('app.elections.voters.store', $election) }}" enctype="multipart/form-data" class="contact-form mt-6">
            @csrf
            <label class="contact-form__full">
                <span>Voter emails</span>
                <textarea name="emails" rows="4" placeholder="one@example.com&#10;two@example.com"></textarea>
            </label>
            <label>
                <span>Or upload a CSV</span>
                <input type="file" name="voters_file" accept=".csv,.txt,text/csv,text/plain">
            </label>
            <div class="admin-filters__actions">
                <button type="submit" class="btn-primary">Save voter list</button>
            </div>
        </form>

        <div class="admin-table-wrap mt-6">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Email</th>
                        <th>Voted</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($voters as $voter)
                        <tr>
                            <td>{{ $voter->email }}</td>
                            <td>{{ $voter->voted_at ? $voter->voted_at->format('M j, g:i A') : 'Not yet' }}</td>
                            <td>
                                <form method="POST" action="{{ route('app.elections.voters.destroy', [$election, $voter]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-secondary">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3">No voter emails yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $voters->links() }}</div>
    </section>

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

    @error('photo')
        <p class="form-status form-status--error mb-4">{{ $message }}</p>
    @enderror
    @error('reason')
        <p class="form-status form-status--error mb-4">{{ $message }}</p>
    @enderror
    @error('confirm')
        <p class="form-status form-status--error mb-4">Enter a reason and confirm the removal.</p>
    @enderror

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
                                    <div style="display:flex;align-items:flex-start;gap:0.75rem;">
                                        <x-candidate-photo :candidate="$total['candidate']" :size="56" />
                                        <div style="min-width:0;flex:1;">
                                            {{ $total['candidate']->name }}
                                            @if ($total['candidate']->manifesto)
                                                <div class="text-xs text-slate-500">{{ $total['candidate']->manifesto }}</div>
                                            @endif
                                            @if ($election->isDraft())
                                                <form method="POST" action="{{ route('app.elections.candidates.photo.update', [$election, $total['candidate']]) }}" enctype="multipart/form-data" style="margin-top:0.5rem;">
                                                    @csrf
                                                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" required>
                                                    <button type="submit" class="btn-secondary">{{ $total['candidate']->photo_path ? 'Replace photo' : 'Upload photo' }}</button>
                                                </form>
                                                @if ($total['candidate']->photo_path)
                                                    <form method="POST" action="{{ route('app.elections.candidates.photo.destroy', [$election, $total['candidate']]) }}" style="margin-top:0.35rem;">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn-secondary">Remove photo</button>
                                                    </form>
                                                @endif
                                                <form method="POST" action="{{ route('app.elections.candidates.destroy', [$election, $total['candidate']]) }}" style="margin-top:0.5rem;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <label>
                                                        <span class="text-xs text-slate-400">Reason for removal</span>
                                                        <input type="text" name="reason" maxlength="500" placeholder="Declined nomination" required>
                                                    </label>
                                                    <label class="auth-check" style="margin-top:0.35rem;">
                                                        <input type="checkbox" name="confirm" value="1" required>
                                                        <span>Confirm removal of {{ $total['candidate']->name }}</span>
                                                    </label>
                                                    <button type="submit" class="btn-secondary">Remove candidate</button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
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
