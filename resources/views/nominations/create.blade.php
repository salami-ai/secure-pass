@extends('layouts.marketing')

@section('title', 'EXCO Election Nomination — ' . $estate->name)
@section('meta_description', 'Submit your nomination for the ' . $estate->name . ' EXCO election.')

@section('content')
<section class="page-hero page-hero--features">
    <div class="page-hero__bg" aria-hidden="true">
        <div class="hero__orb hero__orb--1"></div>
        <div class="hero__orb hero__orb--2"></div>
    </div>
    <div class="page-hero__content">
        <span class="section-kicker">{{ $estate->name }}</span>
        <h1 class="page-hero__title">EXCO Election Nomination</h1>
        <p class="page-hero__subtitle">Submit your nomination for the December 2026 election</p>
    </div>
</section>

<section class="marketing-section">
    <div class="nomination-form-container">
        <div class="nomination-form-card">
            @if ($errors->any())
                <div class="form-status form-status--error mb-4">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
                    </svg>
                    <span>Please correct the errors below.</span>
                </div>
            @endif

            <form method="POST" action="{{ route('nominations.store', ['estate' => $estate->slug]) }}" class="nomination-form">
                @csrf

                <div class="form-section">
                    <h3 class="form-section__title">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                        Nominee Details
                    </h3>
                    
                    <div class="form-grid">
                        <label class="form-field">
                            <span class="form-label">Full Name <em>*</em></span>
                            <input type="text" name="nominee_name" value="{{ old('nominee_name') }}" required placeholder="Enter nominee's full name">
                            @error('nominee_name') <em class="form-error">{{ $message }}</em> @enderror
                        </label>

                        <label class="form-field">
                            <span class="form-label">House/Flat Number <em>*</em></span>
                            <input type="text" name="nominee_unit" value="{{ old('nominee_unit') }}" required placeholder="e.g., Block A, Flat 5">
                            @error('nominee_unit') <em class="form-error">{{ $message }}</em> @enderror
                        </label>

                        <label class="form-field">
                            <span class="form-label">Phone or Email <em>*</em></span>
                            <input type="text" name="nominee_contact" value="{{ old('nominee_contact') }}" required placeholder="Phone number or email">
                            @error('nominee_contact') <em class="form-error">{{ $message }}</em> @enderror
                        </label>

                        <label class="form-field">
                            <span class="form-label">Position <em>*</em></span>
                            <select name="position" required>
                                <option value="">Select position...</option>
                                @foreach ($positions as $key => $label)
                                    <option value="{{ $key }}" @selected(old('position') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('position') <em class="form-error">{{ $message }}</em> @enderror
                        </label>
                    </div>
                </div>

                <div class="form-section">
                    <h3 class="form-section__title">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                        Proposer & Seconder
                    </h3>

                    <div class="form-grid form-grid--2col">
                        <label class="form-field">
                            <span class="form-label">Proposer's Name <em>*</em></span>
                            <input type="text" name="proposer_name" value="{{ old('proposer_name') }}" required placeholder="Full name of proposer">
                            @error('proposer_name') <em class="form-error">{{ $message }}</em> @enderror
                        </label>

                        <label class="form-field">
                            <span class="form-label">Proposer's House/Flat <em>*</em></span>
                            <input type="text" name="proposer_unit" value="{{ old('proposer_unit') }}" required placeholder="e.g., Block B, Flat 3">
                            @error('proposer_unit') <em class="form-error">{{ $message }}</em> @enderror
                        </label>

                        <label class="form-field">
                            <span class="form-label">Seconder's Name <em>*</em></span>
                            <input type="text" name="seconder_name" value="{{ old('seconder_name') }}" required placeholder="Full name of seconder">
                            @error('seconder_name') <em class="form-error">{{ $message }}</em> @enderror
                        </label>

                        <label class="form-field">
                            <span class="form-label">Seconder's House/Flat <em>*</em></span>
                            <input type="text" name="seconder_unit" value="{{ old('seconder_unit') }}" required placeholder="e.g., Block C, Flat 1">
                            @error('seconder_unit') <em class="form-error">{{ $message }}</em> @enderror
                        </label>
                    </div>
                </div>

                <div class="form-section">
                    <h3 class="form-section__title">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="16" y1="13" x2="8" y2="13"/>
                            <line x1="16" y1="17" x2="8" y2="17"/>
                        </svg>
                        Manifesto (Optional)
                    </h3>

                    <label class="form-field">
                        <span class="form-label">Brief Statement or Manifesto</span>
                        <textarea name="manifesto" rows="5" placeholder="Share the nominee's vision, goals, or what they plan to accomplish if elected...">{{ old('manifesto') }}</textarea>
                        <span class="form-hint">Maximum 2000 characters</span>
                        @error('manifesto') <em class="form-error">{{ $message }}</em> @enderror
                    </label>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary btn-primary--glow">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                        Submit Nomination
                    </button>
                </div>
            </form>
        </div>

        <aside class="nomination-aside">
            <div class="nomination-aside__card">
                <h4>Election Timeline</h4>
                <ul class="nomination-timeline">
                    <li class="nomination-timeline__item nomination-timeline__item--active">
                        <span class="nomination-timeline__date">Dec 6–9</span>
                        <span class="nomination-timeline__label">Nominations Open</span>
                    </li>
                    <li class="nomination-timeline__item">
                        <span class="nomination-timeline__date">Dec 10</span>
                        <span class="nomination-timeline__label">Screening</span>
                    </li>
                    <li class="nomination-timeline__item">
                        <span class="nomination-timeline__date">Dec 11</span>
                        <span class="nomination-timeline__label">Campaigning</span>
                    </li>
                    <li class="nomination-timeline__item">
                        <span class="nomination-timeline__date">Dec 12</span>
                        <span class="nomination-timeline__label">Voting Day</span>
                    </li>
                </ul>
            </div>

            <div class="nomination-aside__card">
                <h4>Eligibility Requirements</h4>
                <ul class="nomination-requirements">
                    <li>Must be a registered resident</li>
                    <li>Must have resided for at least 6 months</li>
                    <li>Must be nominated and seconded</li>
                    <li>One post per person</li>
                </ul>
            </div>

            <div class="nomination-aside__card">
                <h4>Need Help?</h4>
                <p>Contact the Electoral Umpire:<br><strong>Pastor Akeem Salami</strong></p>
            </div>
        </aside>
    </div>
</section>
@endsection
