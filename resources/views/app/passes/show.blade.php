@extends('layouts.admin')

@section('title', $pass->visitor_name.' — Secure Pass')
@section('heading', $pass->visitor_name)

@section('content')
    <div class="glass-card p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            @include('app.passes._detail', ['pass' => $pass])
            <div class="admin-actions">
                @if ($pass->canBeApprovedBy(auth()->user()))
                    <form method="POST" action="{{ route('app.passes.approve', $pass) }}">
                        @csrf
                        <button type="submit" class="btn-primary">Approve for gate</button>
                    </form>
                @endif

                @include('app.passes._gate-actions', ['pass' => $pass])

                @if ($pass->canBeEditedBy(auth()->user()))
                    <x-action type="edit" :href="route('app.passes.edit', $pass)" class="btn-secondary" />
                @endif

                @if (
                    $pass->canBeSharedOnWhatsApp()
                    && ($pass->isHost(auth()->user()) || auth()->user()->isEstateAdmin() || auth()->user()->isPlatformAdmin())
                )
                    <x-action type="share" :href="route('resident.passes.show', $pass)" class="btn-primary" label="Share WhatsApp" />
                @endif

                @if ($pass->canBeCancelledBy(auth()->user()))
                    <form method="POST" action="{{ route('app.passes.deny', $pass) }}" onsubmit="return confirm('Cancel this visitor pass?')">
                        @csrf
                        <button type="submit" class="btn-secondary">
                            {{ $pass->isHost(auth()->user()) ? 'Cancel pass' : 'Deny pass' }}
                        </button>
                    </form>
                @endif

                @if ($pass->canBeDeletedBy(auth()->user()))
                    <form method="POST" action="{{ route('app.passes.destroy', $pass) }}" onsubmit="return confirm('Delete this pass permanently?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-secondary">Delete</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
