@extends('layouts.admin')

@section('title', 'Platform support — Secure Pass')
@section('heading', 'Support lookup')

@section('content')
    <form method="GET" class="glass-card mb-6 flex flex-wrap items-end gap-3 p-4">
        <label class="min-w-64 flex-1">
            <span class="mb-1 block text-xs text-slate-500">Search estates, users, visitors, plates, or phones</span>
            <input type="search" name="q" value="{{ $query }}" placeholder="e.g. Oakview, ada@, LND-428JD">
        </label>
        <button type="submit" class="btn-primary">Search</button>
    </form>

    @if ($query === '')
        <div class="glass-card p-5 text-sm text-slate-400">
            Use this tool to quickly find tenant records when supporting an estate admin or gate issue.
        </div>
    @else
        <div class="space-y-6">
            <section class="glass-card p-5">
                <h2 class="section-heading mb-3">Estates</h2>
                @forelse ($estates as $estate)
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-white/5 pb-3 text-sm text-slate-300 last:mb-0 last:border-0 last:pb-0">
                        <div>
                            <a href="{{ route('app.estates.show', $estate) }}" class="font-medium text-white">{{ $estate->name }}</a>
                            <p class="text-slate-400">{{ $estate->city }} • {{ str($estate->subscription_plan)->headline() }} • {{ $estate->users_count }} users</p>
                        </div>
                        <a href="{{ route('app.platform.subscriptions', ['plan' => $estate->subscription_plan]) }}" class="btn-secondary">Subscription</a>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">No estates matched.</p>
                @endforelse
            </section>

            <section class="glass-card p-5">
                <h2 class="section-heading mb-3">Users</h2>
                @forelse ($users as $user)
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-white/5 pb-3 text-sm text-slate-300 last:mb-0 last:border-0 last:pb-0">
                        <div>
                            <a href="{{ route('app.users.show', $user) }}" class="font-medium text-white">{{ $user->name }}</a>
                            <p class="text-slate-400">{{ $user->email }} • {{ str($user->role)->headline() }} • {{ $user->estate?->name ?? 'Platform' }}</p>
                        </div>
                        <x-action type="edit" :href="route('app.users.edit', $user)" class="btn-secondary" />
                    </div>
                @empty
                    <p class="text-sm text-slate-400">No users matched.</p>
                @endforelse
            </section>

            <section class="glass-card p-5">
                <h2 class="section-heading mb-3">Visitor passes</h2>
                @forelse ($passes as $pass)
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-white/5 pb-3 text-sm text-slate-300 last:mb-0 last:border-0 last:pb-0">
                        <div>
                            <a href="{{ route('app.passes.show', $pass) }}" class="font-medium text-white">{{ $pass->visitor_name }}</a>
                            <p class="text-slate-400">
                                {{ $pass->estate?->name }}
                                • {{ str($pass->status)->headline() }}
                                @if ($pass->plate_number)
                                    • {{ $pass->plate_number }}
                                @endif
                            </p>
                        </div>
                        <x-action type="view" :href="route('app.passes.show', $pass)" class="btn-secondary" label="View" />
                    </div>
                @empty
                    <p class="text-sm text-slate-400">No visitor passes matched.</p>
                @endforelse
            </section>
        </div>
    @endif
@endsection
