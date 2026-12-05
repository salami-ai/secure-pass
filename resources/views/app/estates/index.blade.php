@extends('layouts.admin')

@section('title', 'Estates — Secure Pass')
@section('heading', 'Estates')

@section('content')
    <div class="mb-4 flex justify-end">
        <a href="{{ route('app.estates.create') }}" class="btn-primary">Add estate</a>
    </div>
    <div class="glass-card p-5">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Location</th>
                        <th>Plan</th>
                        <th>Users</th>
                        <th>Passes</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($estates as $estate)
                        <tr>
                            <td>{{ $estate->name }}</td>
                            <td>{{ $estate->city }}, {{ $estate->state }}</td>
                            <td>{{ str($estate->subscription_plan)->headline() }}</td>
                            <td>{{ $estate->users_count }}</td>
                            <td>{{ $estate->visitor_passes_count }}</td>
                            <td class="admin-actions">
                                <x-action type="view" :href="route('app.estates.show', $estate)" />
                                <x-action type="edit" :href="route('app.estates.edit', $estate)" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $estates->links() }}</div>
    </div>
@endsection
