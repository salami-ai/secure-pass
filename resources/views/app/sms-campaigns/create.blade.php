@extends('layouts.admin')

@section('title', 'New bulk SMS — Secure Pass')
@section('heading', 'New bulk SMS')

@section('content')
    <form method="POST" action="{{ route('app.sms-campaigns.store') }}" class="glass-card p-5 contact-form">
        @csrf
        <p class="text-sm text-slate-400" style="grid-column: 1 / -1;">
            {{ $residentCount }} residents and {{ $everyoneCount }} people in this estate can receive SMS.
            @if ($smsConfigured)
                Messages are sent through Termii.
            @else
                Termii is not configured yet, so messages are logged locally.
            @endif
        </p>
        <label>
            <span class="field-label--required">Title</span>
            <input type="text" name="title" value="{{ old('title') }}" required>
        </label>
        <label>
            <span class="field-label--required">Audience</span>
            <select name="audience" required>
                <option value="residents" @selected(old('audience', 'residents') === 'residents')>Residents only</option>
                <option value="everyone" @selected(old('audience') === 'everyone')>Residents, guards, and estate admins</option>
            </select>
        </label>
        <label class="contact-form__full">
            <span class="field-label--required">Message</span>
            <textarea name="body" rows="5" maxlength="480" required>{{ old('body') }}</textarea>
        </label>
        <div class="mt-2 flex gap-3" style="grid-column: 1 / -1;">
            <button type="submit" class="btn-primary">Send now</button>
            <a href="{{ route('app.sms-campaigns.index') }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
