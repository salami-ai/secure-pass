<?php

namespace App\Http\Controllers;

use App\Models\AccessEvent;
use App\Models\Estate;
use App\Models\OtpVerification;
use App\Models\VisitorPass;
use Illuminate\Contracts\View\View;

class DemoController extends Controller
{
    public function __invoke(): View
    {
        $estates = Estate::query()
            ->withCount([
                'visitorPasses',
                'visitorPasses as active_passes_count' => fn ($query) => $query->whereIn('status', ['approved', 'checked_in']),
                'accessEvents as walk_in_events_count' => fn ($query) => $query->where('entry_method', 'walk_in'),
                'accessEvents as vehicle_events_count' => fn ($query) => $query->where('entry_method', 'vehicle'),
            ])
            ->orderBy('name')
            ->get();

        $activePasses = VisitorPass::query()
            ->with(['estate', 'host'])
            ->whereIn('status', ['approved', 'checked_in'])
            ->orderByDesc('scheduled_for')
            ->limit(4)
            ->get();

        $recentEvents = AccessEvent::query()
            ->with(['estate', 'visitorPass'])
            ->latest('event_time')
            ->limit(6)
            ->get();

        $totalOtps = OtpVerification::query()->count();

        $otpHealth = [
            'verified' => OtpVerification::query()->where('status', 'verified')->count(),
            'pending' => OtpVerification::query()->where('status', 'pending')->count(),
            'delivery_rate' => $totalOtps > 0
                ? round((OtpVerification::query()->whereIn('status', ['sent', 'verified'])->count() / $totalOtps) * 100)
                : 0,
        ];

        $overview = [
            'total_estates' => $estates->count(),
            'active_visits' => VisitorPass::query()->where('status', 'checked_in')->count(),
            'pending_arrivals' => VisitorPass::query()->where('status', 'approved')->count(),
            'walk_ins_today' => AccessEvent::query()->whereDate('event_time', now()->toDateString())->where('entry_method', 'walk_in')->count(),
            'vehicles_today' => AccessEvent::query()->whereDate('event_time', now()->toDateString())->where('entry_method', 'vehicle')->count(),
        ];

        return view('demo.dashboard', compact('estates', 'activePasses', 'recentEvents', 'otpHealth', 'overview'));
    }
}
