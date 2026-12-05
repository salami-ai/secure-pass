@extends('layouts.marketing')

@section('title', 'Nomination Submitted — ' . $estate->name)

@section('content')
<section class="page-hero page-hero--features">
    <div class="page-hero__bg" aria-hidden="true">
        <div class="hero__orb hero__orb--1"></div>
        <div class="hero__orb hero__orb--2"></div>
    </div>
    <div class="page-hero__content">
        <div class="thanks-icon">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                <polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
        </div>
        <h1 class="page-hero__title">Nomination Submitted!</h1>
        <p class="page-hero__subtitle">Thank you for participating in the {{ $estate->name }} EXCO election.</p>
    </div>
</section>

<section class="marketing-section">
    <div class="thanks-content">
        <div class="thanks-card">
            <h2>What happens next?</h2>
            <ol class="thanks-steps">
                <li>
                    <span class="thanks-steps__number">1</span>
                    <div>
                        <strong>Review</strong>
                        <p>The Electoral Umpire will review your nomination within 24 hours.</p>
                    </div>
                </li>
                <li>
                    <span class="thanks-steps__number">2</span>
                    <div>
                        <strong>Confirmation</strong>
                        <p>The nominee must confirm acceptance of the nomination.</p>
                    </div>
                </li>
                <li>
                    <span class="thanks-steps__number">3</span>
                    <div>
                        <strong>Screening</strong>
                        <p>All nominees will be screened on December 10th.</p>
                    </div>
                </li>
                <li>
                    <span class="thanks-steps__number">4</span>
                    <div>
                        <strong>Campaigning</strong>
                        <p>Approved candidates may campaign on December 11th.</p>
                    </div>
                </li>
            </ol>
        </div>

        <div class="thanks-actions">
            <a href="{{ route('nominations.create', ['estate' => $estate->slug]) }}" class="btn-secondary">
                Submit Another Nomination
            </a>
            <a href="{{ route('home') }}" class="btn-primary">
                Return Home
            </a>
        </div>
    </div>
</section>
@endsection
