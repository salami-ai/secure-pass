@extends('layouts.marketing')

@section('title', $election->title.' — Receipts')
@section('meta_description', 'Vote receipts for '.$election->title)

@section('content')
<section class="page-hero page-hero--features">
    <div class="page-hero__bg" aria-hidden="true">
        <div class="page-hero__orb page-hero__orb--1"></div>
        <div class="page-hero__orb page-hero__orb--2"></div>
    </div>
    <div class="page-hero__inner">
        <div class="page-hero__badge">{{ $election->estate?->name }}</div>
        <h1 class="page-hero__title">{{ $election->title }}</h1>
        <p class="page-hero__support">Vote receipts</p>
    </div>
</section>

<section class="marketing-section">
    <div class="contact-layout">
        @if (session('vote_notice'))
            <div class="form-status">{{ session('vote_notice') }}</div>
        @endif

        <p><a href="{{ route('elections.public.results', ['token' => $election->public_vote_token]) }}">View results</a></p>

        @if (! $published)
            <div class="contact-form">
                <h2 class="section-heading">Receipts are published after the election closes.</h2>
                <p>This page will list receipt codes, and nothing else, once voting has closed.</p>
            </div>
        @else
            <div class="contact-form">
                <h2 class="section-heading">{{ $total }} {{ $total === 1 ? 'vote' : 'votes' }} recorded</h2>
                <p>These receipt codes are in alphabetical order.</p>
                @if ($codes->isEmpty())
                    <p>No receipt codes were issued.</p>
                @else
                    <ul>
                        @foreach ($codes as $code)
                            <li><code>{{ $code }}</code></li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <form method="POST" action="{{ route('elections.public.receipts.check', ['token' => $election->public_vote_token]) }}" class="contact-form" style="margin-top: 1rem;">
                @csrf
                <h2 class="section-heading">Check a receipt</h2>
                <label class="contact-form__full">
                    <span class="field-label--required">Receipt code</span>
                    <input type="text" name="receipt" value="{{ $query }}" autocomplete="off" required>
                </label>
                <button type="submit" class="btn-primary">Check</button>
                @if ($result === 'counted')
                    <p class="form-status">This receipt was counted.</p>
                @elseif ($result === 'not_found')
                    <p class="form-status form-status--error">That receipt was not found.</p>
                @endif
            </form>
        @endif
    </div>
</section>
@endsection
