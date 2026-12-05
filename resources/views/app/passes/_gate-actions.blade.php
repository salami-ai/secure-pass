@if (auth()->user()->isGuard() || auth()->user()->isPlatformAdmin())
    @if ($pass->canBeCheckedIn())
        @if ($pass->isLateArrival())
            <span class="text-sm text-amber-200">Late arrival — within pass window</span>
        @endif
        <form method="POST" action="{{ route('app.passes.check-in', $pass) }}">
            @csrf
            <button type="submit" class="btn-primary">Check in</button>
        </form>
    @elseif ($pass->isAwaitingHostApproval())
        <span class="text-sm text-slate-400">Awaiting host approval</span>
    @elseif ($pass->isCheckedIn())
        <form method="POST" action="{{ route('app.passes.check-out', $pass) }}">
            @csrf
            <button type="submit" class="btn-secondary">Check out</button>
        </form>
    @elseif ($pass->hasCompletedVisit() || $pass->status === 'expired')
        <span class="text-sm bg-red-600 text-white font-bold rounded-b-md rounded-tl-md px-2 py-2">{{ $pass->checkInBlockReason() }}</span>
    @endif
@endif
