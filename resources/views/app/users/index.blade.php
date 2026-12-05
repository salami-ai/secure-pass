@extends('layouts.admin')

@section('title', 'Users — Secure Pass')
@section('heading', 'Users')

@section('content')
    <div class="mb-4 flex justify-end">
        <a href="{{ route('app.users.create') }}" class="btn-primary">Invite user</a>
    </div>

    <form method="GET" action="{{ route('app.users.index') }}" class="glass-card mb-4 p-4 contact-form admin-filters">
        <label>
            <span>Search</span>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Name, email, phone, or unit">
        </label>
        @if (auth()->user()->isPlatformAdmin())
            <label>
                <span>Estate</span>
                <select name="estate_id">
                    <option value="">All estates</option>
                    @foreach ($estates as $estate)
                        <option value="{{ $estate->id }}" @selected($filters['estate_id'] == $estate->id)>{{ $estate->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <label>
            <span>Role</span>
            <select name="role">
                <option value="">All roles</option>
                @foreach ($roles as $role)
                    <option value="{{ $role }}" @selected($filters['role'] === $role)>{{ str($role)->headline() }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>Status</span>
            <select name="status">
                <option value="">All statuses</option>
                <option value="active" @selected($filters['status'] === 'active')>Active</option>
                <option value="pending" @selected($filters['status'] === 'pending')>Invite pending</option>
            </select>
        </label>
        <div class="admin-filters__actions">
            <button type="submit" class="btn-primary">Filter</button>
            <a href="{{ route('app.users.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>

    <div class="glass-card p-5">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Estate</th>
                        <th>Levy owing</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $managedUser)
                        <tr>
                            <td>{{ $managedUser->name }}</td>
                            <td>{{ $managedUser->email }}</td>
                            <td>{{ str($managedUser->role)->headline() }}</td>
                            <td>{{ $managedUser->estate?->name ?? '—' }}</td>
                            <td>{{ $managedUser->outstandingLevyLabel() }}</td>
                            <td>
                                @if ($managedUser->hasSetPassword())
                                    Active
                                @else
                                    Invite pending
                                @endif
                            </td>
                            <td class="admin-actions">
                                <x-action type="view" :href="route('app.users.show', $managedUser)" />
                                <x-action type="edit" :href="route('app.users.edit', $managedUser)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">No users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $users->links() }}</div>
    </div>
@endsection
