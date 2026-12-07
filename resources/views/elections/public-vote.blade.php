@extends('layouts.marketing')

@section('title', $election->title.' — Vote')
@section('meta_description', 'Vote in '.$election->title)

@section('content')
<section class="page-hero page-hero--features">
    <div class="page-hero__bg" aria-hidden="true">
        <div class="page-hero__orb page-hero__orb--1"></div>
        <div class="page-hero__orb page-hero__orb--2"></div>
    </div>
    <div class="page-hero__inner">
        <div class="page-hero__badge">{{ $election->estate?->name }}</div>
        <h1 class="page-hero__title">{{ $election->title }}</h1>
        <p class="page-hero__support">
            {{ $election->starts_at->timezone(config('app.timezone'))->format('M j, Y g:i A') }}
            – {{ $election->ends_at->timezone(config('app.timezone'))->format('M j, Y g:i A') }}
        </p>
    </div>
</section>

<section class="marketing-section">
    <div class="contact-layout">
        @if (session('vote_notice'))
            <div class="form-status">{{ session('vote_notice') }}</div>
        @endif
        @if (session('vote_error'))
            <div class="form-status form-status--error">{{ session('vote_error') }}</div>
        @endif

        @if ($step === 'closed')
            <div class="contact-form">
                <h2 class="section-heading">Voting is not open right now.</h2>
                <p>This link only accepts ballots while the election is open and inside its voting window.</p>
            </div>
        @elseif ($step === 'email')
            <form method="POST" action="{{ route('elections.public.email', ['token' => $election->public_vote_token]) }}" class="contact-form">
                @csrf
                <h2 class="section-heading">Vote with your email</h2>
                <p>Enter the email address the estate has on its voter list. We will send a 6-digit code if it is listed.</p>
                <label class="contact-form__full">
                    <span class="field-label--required">Email</span>
                    <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                </label>
                @error('email')
                    <p class="form-status form-status--error">{{ $message }}</p>
                @enderror
                <button type="submit" class="btn-primary">Email me a code</button>
            </form>
        @elseif ($step === 'code')
            <form method="POST" action="{{ route('elections.public.verify', ['token' => $election->public_vote_token]) }}" class="contact-form">
                @csrf
                <h2 class="section-heading">Enter your code</h2>
                <p>If {{ $pendingEmail }} is on the voter list, the code is in that inbox. It expires in 10 minutes.</p>
                <label class="contact-form__full">
                    <span class="field-label--required">6-digit code</span>
                    <input type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code">
                </label>
                <button type="submit" class="btn-primary">Continue</button>
            </form>
            <form method="POST" action="{{ route('elections.public.email', ['token' => $election->public_vote_token]) }}" class="contact-form" style="margin-top: 1rem;">
                @csrf
                <input type="hidden" name="email" value="{{ $pendingEmail }}">
                <button type="submit" class="btn-secondary">Send another code</button>
            </form>
        @else
            <form method="POST" action="{{ route('elections.public.cast', ['token' => $election->public_vote_token]) }}" class="contact-form">
                @csrf
                <h2 class="section-heading">Your ballot</h2>
                <p>Choose one candidate for each position. You can change your vote until voting closes.</p>
                @foreach ($election->positions as $position)
                    <fieldset class="contact-form__full">
                        <legend class="section-heading">{{ $position->title }}</legend>
                        @foreach ($position->candidates as $candidate)
                            <label class="auth-check">
                                <input
                                    type="radio"
                                    name="choices[{{ $position->id }}]"
                                    value="{{ $candidate->id }}"
                                    @checked(old('choices.'.$position->id, $choices[$position->id] ?? null) == $candidate->id)
                                    required
                                >
                                <span>
                                    {{ $candidate->name }}
                                    @if ($candidate->manifesto)
                                        <span class="block text-sm text-slate-400">{{ $candidate->manifesto }}</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </fieldset>
                @endforeach
                <button type="submit" class="btn-primary">Cast ballot</button>
            </form>
        @endif
    </div>
</section>
@endsection
