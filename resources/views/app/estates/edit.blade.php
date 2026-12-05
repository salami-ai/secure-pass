@extends('layouts.admin')

@section('title', 'Edit estate — Secure Pass')
@section('heading', 'Edit estate')

@section('content')
    <form method="POST" action="{{ route('app.estates.update', $estate) }}" class="glass-card p-5">
        @csrf
        @method('PUT')
        @include('app.estates._form', ['estate' => $estate])
        <div class="mt-5 flex gap-3">
            <button type="submit" class="btn-primary">Update estate</button>
            <a href="{{ route('app.estates.show', $estate) }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
