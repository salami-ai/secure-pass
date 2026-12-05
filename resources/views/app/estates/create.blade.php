@extends('layouts.admin')

@section('title', 'Create estate — Secure Pass')
@section('heading', 'Create estate')

@section('content')
    <form method="POST" action="{{ route('app.estates.store') }}" class="glass-card p-5">
        @csrf
        @include('app.estates._form')
        <div class="mt-5 flex gap-3">
            <button type="submit" class="btn-primary">Save estate</button>
            <a href="{{ route('app.estates.index') }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
