@extends('layouts.marketing')

@section('title', $election->title.' — Results')
@section('meta_description', 'Results for '.$election->title)

@section('content')
<style>
    .result-position { margin-top: 1.5rem; }
    .result-position > p { margin: 0.35rem 0; }
    .result-candidate {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin: 0.55rem 0;
        padding: 0.65rem 0.75rem;
    }
    .result-candidate__meta { min-width: 0; flex: 1; }
    .result-candidate__meta p { margin: 0.15rem 0 0; }
    .result-winner {
        border: 2px solid #0f766e;
        border-radius: 0.75rem;
    }
    .result-note {
        display: inline-block;
        margin-left: 0.4rem;
        font-size: 0.85rem;
        font-weight: 700;
    }
    .result-tie { margin-top: 0.5rem; }
    .result-links { display: flex; flex-wrap: wrap; gap: 0.75rem 1rem; margin-top: 1.25rem; }
    @media (max-width: 640px) {
        .result-candidate { align-items: flex-start; }
    }
</style>
<section class="page-hero page-hero--features">
    <div class="page-hero__bg" aria-hidden="true">
        <div class="page-hero__orb page-hero__orb--1"></div>
        <div class="page-hero__orb page-hero__orb--2"></div>
    </div>
    <div class="page-hero__inner">
        <div class="page-hero__badge">{{ $election->estate?->name }}</div>
        <h1 class="page-hero__title">{{ $election->title }}</h1>
        <p class="page-hero__support">Election results</p>
    </div>
</section>

<section class="marketing-section">
    <div class="contact-layout">
        <div class="contact-form">
            @include('elections.partials.published-results')
            <div class="result-links">
                <a href="{{ route('elections.public.receipts', ['token' => $election->public_vote_token]) }}">View receipt list</a>
                @if ($summary['closed'] ?? false)
                    <a href="{{ route('elections.public.results.print', ['token' => $election->public_vote_token]) }}">Print results</a>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
