@extends('layouts.admin')

@section('title', 'Edit visitor pass — Secure Pass')
@section('heading', 'Edit visitor pass')

@section('content')
    <form method="POST" action="{{ route('app.passes.update', $pass) }}" class="glass-card p-5">
        @csrf
        @method('PUT')
        @include('app.passes._form', ['pass' => $pass])
        <div class="mt-5 flex gap-3">
            <button type="submit" class="btn-primary">Update pass</button>
            <a href="{{ route('app.passes.show', $pass) }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
