@php $isEdit = isset($pass) && $pass; @endphp

<div class="contact-form">
    <p class="form-required-note">Required fields are marked with <span class="field-label--required"></span></p>

    @unless (auth()->user()->isResident())
        @if (auth()->user()->isPlatformAdmin())
            <label>
                <span class="field-label--required">Estate</span>
                <select name="estate_id" required>
                    @foreach ($estates as $estate)
                        <option value="{{ $estate->id }}" @selected(old('estate_id', $pass->estate_id ?? auth()->user()->estate_id) == $estate->id)>{{ $estate->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <label>
            <span class="field-label--required">Host resident</span>
            <select name="host_user_id" required>
                @foreach ($hosts as $host)
                    <option value="{{ $host->id }}" @selected(old('host_user_id', $pass->host_user_id ?? '') == $host->id)>
                        {{ $host->name }} @if($host->unit_number) ({{ $host->unit_number }}) @endif
                    </option>
                @endforeach
            </select>
            @error('host_user_id') <em>{{ $message }}</em> @enderror
        </label>
    @endunless

    <label>
        <span class="field-label--required">Visitor name</span>
        <input type="text" name="visitor_name" value="{{ old('visitor_name', $pass->visitor_name ?? '') }}" required>
        @error('visitor_name') <em>{{ $message }}</em> @enderror
    </label>
    <label>
        <span class="field-label--required">Visitor phone</span>
        <input type="text" name="visitor_phone" value="{{ old('visitor_phone', $pass->visitor_phone ?? '') }}" placeholder="e.g. 0809 123 4567" required>
        <span class="field-hint">Local numbers are saved with +234 for WhatsApp.</span>
        @error('visitor_phone') <em>{{ $message }}</em> @enderror
    </label>
    <label>
        <span class="field-label--required">Visit purpose</span>
        <input type="text" name="visit_purpose" value="{{ old('visit_purpose', $pass->visit_purpose ?? '') }}" required>
        @error('visit_purpose') <em>{{ $message }}</em> @enderror
    </label>
    <label>
        <span class="field-label--required">Entry method</span>
        <select name="entry_method" required>
            @foreach (['walk_in', 'vehicle'] as $method)
                <option value="{{ $method }}" @selected(old('entry_method', $pass->entry_method ?? 'walk_in') === $method)>{{ str($method)->headline() }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span>Vehicle make <span class="field-hint">(required for vehicle)</span></span>
        <input type="text" name="vehicle_make" value="{{ old('vehicle_make', $pass->vehicle_make ?? '') }}">
        @error('vehicle_make') <em>{{ $message }}</em> @enderror
    </label>
    <label>
        <span>Vehicle color <span class="field-hint">(required for vehicle)</span></span>
        <input type="text" name="vehicle_color" value="{{ old('vehicle_color', $pass->vehicle_color ?? '') }}">
        @error('vehicle_color') <em>{{ $message }}</em> @enderror
    </label>
    <label>
        <span>Plate number <span class="field-hint">(required for vehicle)</span></span>
        <input type="text" name="plate_number" value="{{ old('plate_number', $pass->plate_number ?? '') }}">
        @error('plate_number') <em>{{ $message }}</em> @enderror
    </label>
    <label>
        <span class="field-label--required">Status</span>
        <select name="status" required>
            @php
                $statusOptions = auth()->user()->isPlatformAdmin()
                    ? ['pending', 'approved', 'checked_in', 'checked_out', 'expired', 'denied']
                    : ['pending', 'approved'];
            @endphp
            @foreach ($statusOptions as $status)
                <option value="{{ $status }}" @selected(old('status', $pass->status ?? 'approved') === $status)>{{ str($status)->headline() }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span>Preferred OTP channel</span>
        <select name="preferred_otp_channel">
            <option value="">Estate / host default</option>
            @foreach (['whatsapp', 'whatsapp_share', 'sms'] as $channel)
                <option value="{{ $channel }}" @selected(old('preferred_otp_channel', $pass->preferred_otp_channel ?? '') === $channel)>{{ str($channel)->replace('_', ' ')->headline() }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span class="field-label--required">Scheduled for</span>
        <input type="datetime-local" name="scheduled_for" value="{{ old('scheduled_for', isset($pass) && $pass?->scheduled_for ? $pass->scheduled_for->format('Y-m-d\\TH:i') : now()->addHour()->format('Y-m-d\\TH:i')) }}" required>
        @error('scheduled_for') <em>{{ $message }}</em> @enderror
    </label>
    <label>
        <span>Expires at</span>
        <input type="datetime-local" name="expires_at" value="{{ old('expires_at', isset($pass) && $pass?->expires_at ? $pass->expires_at->format('Y-m-d\\TH:i') : '') }}">
        <span class="field-hint">Optional. Leave blank to default to 2 hours after the scheduled time.</span>
    </label>
    <label class="contact-form__full">
        <span>Notes</span>
        <textarea name="notes" rows="4">{{ old('notes', $pass->notes ?? '') }}</textarea>
    </label>
</div>
