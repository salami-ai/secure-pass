@extends('layouts.admin')

@section('title', 'New election — Secure Pass')
@section('heading', 'New EXCO election')

@section('content')
    <form method="POST" action="{{ route('app.elections.store') }}" class="glass-card p-5 contact-form">
        @csrf
        <p class="form-required-note" style="grid-column: 1 / -1;">Required fields are marked with <span class="field-label--required"></span></p>
        <label>
            <span class="field-label--required">Title</span>
            <input type="text" name="title" value="{{ old('title') }}" required>
        </label>
        <label>
            <span class="field-label--required">Voting starts</span>
            <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required>
        </label>
        <label>
            <span class="field-label--required">Voting ends</span>
            <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" required>
        </label>
        <label class="contact-form__full">
            <span>Description</span>
            <textarea name="description" rows="3">{{ old('description') }}</textarea>
        </label>
        <label class="contact-form__full">
            <span class="field-label--required">Positions (one per line)</span>
            <textarea name="positions" rows="5" required placeholder="Chairman&#10;Secretary&#10;Treasurer">{{ old('positions') }}</textarea>
        </label>
        <div class="mt-2 flex gap-3" style="grid-column: 1 / -1;">
            <button type="submit" class="btn-primary">Create election</button>
            <a href="{{ route('app.elections.index') }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
