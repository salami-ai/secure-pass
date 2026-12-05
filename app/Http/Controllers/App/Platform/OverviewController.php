<?php

namespace App\Http\Controllers\App\Platform;

use App\Http\Controllers\Controller;
use App\Models\AccessEvent;
use App\Models\Estate;
use App\Models\EstateAccessRequest;
use App\Models\OtpVerification;
use App\Models\User;
use App\Models\VisitorPass;
use Illuminate\View\View;

class OverviewController extends Controller
{
    public function __invoke(): View
    {
        $estateQuery = Estate::query();

        $stats = [
            'estates_total' => (clone $estateQuery)->count(),
            'estates_active' => (clone $estateQuery)->where('subscription_status', 'active')->count(),
            'estates_trial' => (clone $estateQuery)->where('subscription_status', 'trial')->count(),
            'sms_enabled' => (clone $estateQuery)->where('sms_enabled', true)->count(),
            'users_total' => User::query()->where('role', '!=', 'platform_admin')->count(),
            'passes_active' => VisitorPass::query()->whereIn('status', ['approved', 'checked_in'])->count(),
            'events_today' => AccessEvent::query()->whereDate('event_time', today())->count(),
            'otp_verified' => OtpVerification::query()->where('status', 'verified')->count(),
            'otp_pending_share' => OtpVerification::query()->where('status', 'pending_share')->count(),
            'access_requests_pending' => EstateAccessRequest::query()->where('status', 'pending')->count(),
        ];

        $estates = Estate::query()
            ->withCount([
                'users',
                'visitorPasses',
                'visitorPasses as active_passes_count' => fn ($query) => $query->whereIn('status', ['approved', 'checked_in']),
                'accessEvents as events_today_count' => fn ($query) => $query->whereDate('event_time', today()),
            ])
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get();

        $planBreakdown = Estate::query()
            ->selectRaw('subscription_plan, count(*) as total')
            ->groupBy('subscription_plan')
            ->pluck('total', 'subscription_plan');

        $recentEvents = AccessEvent::query()
            ->with(['estate', 'visitorPass'])
            ->latest('event_time')
            ->limit(10)
            ->get();

        return view('app.platform.overview', compact('stats', 'estates', 'planBreakdown', 'recentEvents'));
    }
}
