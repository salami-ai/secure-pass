<div class="grid gap-2 text-sm text-slate-300">
    <p><span class="text-slate-500">Pass code:</span> <span class="font-mono text-base text-white">{{ $pass->otp_code ?? '—' }}</span></p>
    <p><span class="text-slate-500">Estate:</span> {{ $pass->estate?->name }}</p>
    <p><span class="text-slate-500">Host:</span> {{ $pass->host?->name }}</p>
    <p><span class="text-slate-500">Purpose:</span> {{ $pass->visit_purpose }}</p>
    <p><span class="text-slate-500">Entry:</span> {{ str($pass->entry_method)->headline() }}</p>
    <p><span class="text-slate-500">Status:</span> {{ str($pass->status)->headline() }}
        @if ($pass->isLateArrival())
            <span class="text-amber-200">(late arrival)</span>
        @endif
    </p>
    <p><span class="text-slate-500">Scheduled:</span> {{ $pass->scheduled_for?->format('M j, Y g:i A') }}</p>
    @if ($pass->expires_at)
        <p><span class="text-slate-500">Valid until:</span> {{ $pass->expires_at->format('M j, Y g:i A') }}</p>
    @endif
    @if ($pass->checked_in_at)
        <p><span class="text-slate-500">Checked in:</span> {{ $pass->checked_in_at->format('M j, Y g:i A') }}</p>
    @endif
    @if ($pass->checked_out_at)
        <p><span class="text-slate-500">Checked out:</span> {{ $pass->checked_out_at->format('M j, Y g:i A') }}</p>
    @endif
    @if ($pass->plate_number)
        <p><span class="text-slate-500">Vehicle:</span> {{ $pass->vehicle_color }} {{ $pass->vehicle_make }} • {{ $pass->plate_number }}</p>
    @endif
    @if ($pass->notes)
        <p><span class="text-slate-500">Notes:</span> {{ $pass->notes }}</p>
    @endif
</div>
