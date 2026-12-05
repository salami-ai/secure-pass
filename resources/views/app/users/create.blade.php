@extends('layouts.admin')

@section('title', 'Invite user — Secure Pass')
@section('heading', 'Invite user')

@section('content')
    <form method="POST" action="{{ route('app.users.store') }}" class="glass-card p-5">
        @csrf
        @include('app.users._form')
        <div class="mt-5 flex gap-3">
            <button type="submit" class="btn-primary">Send invite</button>
            <a href="{{ route('app.users.index') }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
