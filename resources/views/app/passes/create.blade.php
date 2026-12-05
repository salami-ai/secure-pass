@extends('layouts.admin')

@section('title', 'Create visitor pass — Secure Pass')
@section('heading', 'Create visitor pass')

@section('content')
    <form method="POST" action="{{ route('app.passes.store') }}" class="glass-card p-5">
        @csrf
        @include('app.passes._form')
        <div class="mt-5 flex gap-3">
            <button type="submit" class="btn-primary">Save pass</button>
            <a href="{{ route('app.passes.index') }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
