@extends('layouts.marketing')

@section('title', 'Nomination Submitted — ' . $estate->name)

@section('content')
<section class="page-hero page-hero--features">
    <div class="page-hero__bg" aria-hidden="true">
        <div class="page-hero__orb page-hero__orb--1"></div>
        <div class="page-hero__orb page-hero__orb--2"></div>
    </div>
    <div class="page-hero__inner">
        <div class="page-hero__badge">{{ $estate->name }}</div>
        <h1 class="page-hero__title">Nomination <span class="text-gradient">submitted.</span></h1>
        <p class="page-hero__support">Thank you for participating in the {{ $estate->name }} EXCO election. The Electoral Umpire will review this nomination shortly.</p>
    </div>
</section>

<section class="marketing-section">
    <div class="contact-layout">
        <article class="contact-aside reveal">
            <div class="contact-aside__icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h2>What happens next</h2>
            <ol>
                <li>
                    <strong>Review</strong>
                    <span>The Electoral Umpire reviews the nomination within 24 hours.</span>
                </li>
                <li>
                    <strong>Confirmation</strong>
                    <span>The nominee confirms they accept the nomination.</span>
                </li>
                <li>
                    <strong>Screening</strong>
                    <span>Nominees are screened on December 10, and the candidate list is published.</span>
                </li>
                <li>
                    <strong>Campaigning</strong>
                    <span>Approved candidates may campaign on December 11.</span>
                </li>
            </ol>
        </article>

        <aside class="contact-aside reveal">
            <div class="contact-aside__icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <h2>Election timeline</h2>
            <ol>
                <li>
                    <strong>Dec 10 · Screening</strong>
                    <span>The final candidate list is published.</span>
                </li>
                <li>
                    <strong>Dec 11 · Campaigning</strong>
                    <span>Candidates may address the estate platform.</span>
                </li>
                <li>
                    <strong>Dec 12 · Voting</strong>
                    <span>Online voting is open 8:00 AM – 6:00 PM. Results at 7:00 PM.</span>
                </li>
            </ol>
            <p style="display:flex;flex-wrap:wrap;gap:0.75rem;margin:1.5rem 0 0">
                <a href="{{ route('nominations.create', ['estate' => $estate->slug]) }}" class="btn-secondary">Submit another nomination</a>
                <a href="{{ route('home') }}" class="btn-primary btn-glow">Return home</a>
            </p>
        </aside>
    </div>
</section>
@endsection
