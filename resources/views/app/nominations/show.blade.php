@extends('layouts.admin')

@section('title', 'Nomination: ' . $nomination->nominee_name)
@section('heading', 'Nomination Details')

@section('content')
<div class="mb-4">
    <a href="{{ route('app.nominations.index') }}" class="text-sm text-slate-400 hover:text-slate-200">
        ← Back to all nominations
    </a>
</div>

<div class="admin-card mb-6">
    <div class="admin-card__header">
        <div>
            <h2>{{ $nomination->nominee_name }}</h2>
            <p class="text-slate-400">{{ $nomination->positionLabel() }}</p>
        </div>
        <span @class([
            'pass-status-pill',
            'pass-status-pill--pending' => $nomination->isPending(),
            'pass-status-pill--checked-in' => $nomination->isAccepted(),
            'pass-status-pill--denied' => $nomination->isRejected() || $nomination->isDeclined(),
        ])>
            {{ $nomination->statusLabel() }}
        </span>
    </div>

    <div class="nomination-details">
        <div class="nomination-details__section">
            <h4>Nominee Information</h4>
            <dl class="nomination-dl">
                <dt>Full Name</dt>
                <dd>{{ $nomination->nominee_name }}</dd>
                
                <dt>House/Flat</dt>
                <dd>{{ $nomination->nominee_unit }}</dd>
                
                <dt>Contact</dt>
                <dd>{{ $nomination->nominee_contact }}</dd>
                
                <dt>Position</dt>
                <dd>{{ $nomination->positionLabel() }}</dd>
            </dl>
        </div>

        <div class="nomination-details__section">
            <h4>Proposer & Seconder</h4>
            <dl class="nomination-dl">
                <dt>Proposer</dt>
                <dd>{{ $nomination->proposer_name }} ({{ $nomination->proposer_unit }})</dd>
                
                <dt>Seconder</dt>
                <dd>{{ $nomination->seconder_name }} ({{ $nomination->seconder_unit }})</dd>
            </dl>
        </div>

        @if ($nomination->manifesto)
            <div class="nomination-details__section nomination-details__section--full">
                <h4>Manifesto</h4>
                <div class="nomination-manifesto">
                    {{ $nomination->manifesto }}
                </div>
            </div>
        @endif

        @if (($nomination->isRejected() || $nomination->isDeclined()) && $nomination->rejection_reason)
            <div class="nomination-details__section nomination-details__section--full">
                <h4>{{ $nomination->isDeclined() ? 'Decline Reason' : 'Rejection Reason' }}</h4>
                <div class="nomination-rejection">
                    {{ $nomination->rejection_reason }}
                </div>
            </div>
        @endif

        @if ($nomination->reviewer)
            <div class="nomination-details__section">
                <h4>Review Information</h4>
                <dl class="nomination-dl">
                    <dt>Reviewed By</dt>
                    <dd>{{ $nomination->reviewer->name }}</dd>
                    
                    <dt>Reviewed At</dt>
                    <dd>{{ $nomination->reviewed_at->format('M j, Y g:i A') }}</dd>
                </dl>
            </div>
        @endif

        <div class="nomination-details__meta">
            <span>Submitted {{ $nomination->created_at->format('M j, Y g:i A') }}</span>
        </div>
    </div>
</div>

@if ($nomination->isPending())
    <div class="admin-card">
        <div class="admin-card__header">
            <h3>Review Nomination</h3>
        </div>
        
        <div class="nomination-actions">
            <form method="POST" action="{{ route('app.nominations.accept', $nomination) }}" class="inline">
                @csrf
                <button type="submit" class="btn-primary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                    Accept Nomination
                </button>
            </form>

            <form method="POST" action="{{ route('app.nominations.reject', $nomination) }}" class="nomination-reject-form">
                @csrf
                <label class="form-field">
                    <span class="form-label">Rejection Reason (optional)</span>
                    <input type="text" name="rejection_reason" placeholder="e.g., Does not meet residency requirement">
                </label>
                <button type="submit" class="btn-secondary btn-secondary--danger">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                    Reject Nomination
                </button>
            </form>
        </div>
    </div>
@endif
@endsection
