@extends('layouts.marketing')

@section('title', 'EXCO Election Nomination — ' . $estate->name)
@section('meta_description', 'Submit your nomination for the ' . $estate->name . ' EXCO election.')

@section('content')
<section class="page-hero page-hero--features">
    <div class="page-hero__bg" aria-hidden="true">
        <div class="page-hero__orb page-hero__orb--1"></div>
        <div class="page-hero__orb page-hero__orb--2"></div>
    </div>
    <div class="page-hero__inner">
        <div class="page-hero__badge">{{ $estate->name }}</div>
        <h1 class="page-hero__title">EXCO election <span class="text-gradient">nomination.</span></h1>
        <p class="page-hero__support">Submit a nominee, a proposer, and a seconder for the December 2026 election. Nominations close at 11:59 PM on December 9.</p>
    </div>
</section>

<section class="marketing-section">
    <div class="contact-layout">
        <form method="POST" action="{{ route('nominations.store', ['estate' => $estate->slug]) }}" class="contact-form reveal">
            @csrf

            @if ($errors->any())
                <div class="form-status form-status--error">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Please correct the errors below.
                </div>
            @endif

            <p class="form-required-note contact-form__full">Required fields are marked with <span class="field-label--required"></span></p>

            <div class="contact-form__full">
                <p class="section-kicker" style="margin:0">Nominee</p>
                <h2 class="section-heading" style="margin:0.2rem 0 0">Who is being nominated</h2>
            </div>

            <label>
                <span class="field-label--required">Full name</span>
                <input type="text" name="nominee_name" value="{{ old('nominee_name') }}" required placeholder="Nominee's full name" autocomplete="name">
                @error('nominee_name') <em>{{ $message }}</em> @enderror
            </label>

            <label>
                <span class="field-label--required">House / flat number</span>
                <input type="text" name="nominee_unit" value="{{ old('nominee_unit') }}" required placeholder="e.g. Block A, Flat 5">
                @error('nominee_unit') <em>{{ $message }}</em> @enderror
            </label>

            <label>
                <span class="field-label--required">Phone or email</span>
                <input type="text" name="nominee_contact" value="{{ old('nominee_contact') }}" required placeholder="Phone number or email" autocomplete="tel">
                @error('nominee_contact') <em>{{ $message }}</em> @enderror
            </label>

            <label>
                <span class="field-label--required">Position</span>
                <select name="position" required>
                    <option value="">Select a position</option>
                    @foreach ($positions as $key => $label)
                        <option value="{{ $key }}" @selected(old('position') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('position') <em>{{ $message }}</em> @enderror
            </label>

            <div class="contact-form__full">
                <p class="section-kicker" style="margin:0.85rem 0 0">Proposer and seconder</p>
                <h2 class="section-heading" style="margin:0.2rem 0 0">Who is supporting this nomination</h2>
            </div>

            <label>
                <span class="field-label--required">Proposer's name</span>
                <input type="text" name="proposer_name" value="{{ old('proposer_name') }}" required placeholder="Full name of the proposer">
                @error('proposer_name') <em>{{ $message }}</em> @enderror
            </label>

            <label>
                <span class="field-label--required">Proposer's house / flat</span>
                <input type="text" name="proposer_unit" value="{{ old('proposer_unit') }}" required placeholder="e.g. Block B, Flat 3">
                @error('proposer_unit') <em>{{ $message }}</em> @enderror
            </label>

            <label>
                <span class="field-label--required">Seconder's name</span>
                <input type="text" name="seconder_name" value="{{ old('seconder_name') }}" required placeholder="Full name of the seconder">
                @error('seconder_name') <em>{{ $message }}</em> @enderror
            </label>

            <label>
                <span class="field-label--required">Seconder's house / flat</span>
                <input type="text" name="seconder_unit" value="{{ old('seconder_unit') }}" required placeholder="e.g. Block C, Flat 1">
                @error('seconder_unit') <em>{{ $message }}</em> @enderror
            </label>

            <label class="contact-form__full">
                <span>Brief statement or manifesto</span>
                <textarea name="manifesto" rows="5" placeholder="Optional. The nominee's goals, in their own words. Maximum 2000 characters.">{{ old('manifesto') }}</textarea>
                @error('manifesto') <em>{{ $message }}</em> @enderror
            </label>

            <button type="submit" class="btn-primary btn-glow btn-lg contact-form__submit">
                Submit nomination
                <svg class="btn-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            </button>
        </form>

        <aside class="contact-aside reveal">
            <div class="contact-aside__icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <h2>Election timeline</h2>
            <ol>
                <li>
                    <strong>Dec 5–9 · Nominations</strong>
                    <span>This form is open through 11:59 PM on December 9.</span>
                </li>
                <li>
                    <strong>Dec 10 · Screening</strong>
                    <span>Nominees are screened and the final candidate list is published.</span>
                </li>
                <li>
                    <strong>Dec 11 · Campaigning</strong>
                    <span>Approved candidates may address the estate platform.</span>
                </li>
                <li>
                    <strong>Dec 12 · Voting</strong>
                    <span>Online voting is open 8:00 AM – 6:00 PM. Results at 7:00 PM.</span>
                </li>
            </ol>

            <p class="section-kicker" style="margin:1.75rem 0 0.35rem">Eligibility</p>
            <ol>
                <li>
                    <strong>Registered resident</strong>
                    <span>A tenant or landlord on the estate platform.</span>
                </li>
                <li>
                    <strong>Six months in the estate</strong>
                    <span>The nominee must have lived here for at least 6 months.</span>
                </li>
                <li>
                    <strong>Nominated and seconded</strong>
                    <span>Self-nomination is allowed, and still needs a seconder.</span>
                </li>
                <li>
                    <strong>One post per person</strong>
                    <span>A resident may be nominated for one position only.</span>
                </li>
            </ol>

            <p class="section-kicker" style="margin:1.75rem 0 0.35rem">Need help?</p>
            <p style="margin:0;color:var(--sp-body);line-height:1.6">Contact the Electoral Umpire, <strong style="color:var(--sp-ink)">Pastor Akeem Salami</strong>.</p>
        </aside>
    </div>
</section>
@endsection
