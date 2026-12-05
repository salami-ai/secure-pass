@extends('layouts.admin')

@section('title', 'Edit user — Secure Pass')
@section('heading', 'Edit user')

@section('content')
    <form method="POST" action="{{ route('app.users.update', $managedUser) }}" class="glass-card p-5">
        @csrf
        @method('PUT')
        @include('app.users._form', ['managedUser' => $managedUser])
        <div class="mt-5 flex gap-3">
            <button type="submit" class="btn-primary">Update user</button>
            <a href="{{ route('app.users.show', $managedUser) }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
