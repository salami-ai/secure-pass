@extends('layouts.admin')

@section('title', $managedUser->name.' — Secure Pass')
@section('heading', $managedUser->name)

@section('content')
    <div class="glass-card p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="grid gap-2 text-sm text-slate-300">
                <p><span class="text-slate-500">Email:</span> {{ $managedUser->email }}</p>
                <p><span class="text-slate-500">Role:</span> {{ str($managedUser->role)->headline() }}</p>
                <p><span class="text-slate-500">Estate:</span> {{ $managedUser->estate?->name ?? '—' }}</p>
                <p><span class="text-slate-500">Unit:</span> {{ $managedUser->unit_number ?? '—' }}</p>
                <p><span class="text-slate-500">Levy liable:</span> {{ $managedUser->isLiableForLevies() ? 'Yes' : 'No' }}</p>
                <p><span class="text-slate-500">Phone:</span> {{ $managedUser->phone ?? '—' }}</p>
                <p>
                    <span class="text-slate-500">Registration:</span>
                    @if ($managedUser->hasSetPassword())
                        Complete
                    @else
                        Invite pending
                        @if ($managedUser->invitation_sent_at)
                            <span class="text-slate-500">(sent {{ $managedUser->invitation_sent_at->diffForHumans() }})</span>
                        @endif
                    @endif
                </p>
            </div>
            <div class="admin-actions">
                @unless ($managedUser->hasSetPassword())
                    <form method="POST" action="{{ route('app.users.resend-invitation', $managedUser) }}">
                        @csrf
                        <button type="submit" class="btn-primary">Resend invite</button>
                    </form>
                @endunless
                <x-action type="edit" :href="route('app.users.edit', $managedUser)" class="btn-secondary" />
                @unless (auth()->id() === $managedUser->id)
                    <form method="POST" action="{{ route('app.users.destroy', $managedUser) }}" onsubmit="return confirm('Delete this user?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-secondary">Delete</button>
                    </form>
                @endunless
            </div>
        </div>
    </div>
@endsection
