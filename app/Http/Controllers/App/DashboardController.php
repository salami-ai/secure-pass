<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AccessEvent;
use App\Models\User;
use App\Models\VisitorPass;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user()->loadMissing('estate');

        return match (true) {
            $user->isPlatformAdmin() => redirect()->route('app.platform.overview'),
            $user->isGuard() => $this->gateDashboard($user),
            $user->isEstateAdmin() => $this->estateAdminDashboard($user),
            $user->isResident() => $this->residentDashboard($user),
            default => abort(403),
        };
    }

    private function estateAdminDashboard(User $user): View
    {
        $estate = $user->estate;
        abort_unless($estate, 403);

        $passQuery = VisitorPass::query()->where('estate_id', $estate->id);
        $userQuery = User::query()->where('estate_id', $estate->id);
        $eventQuery = AccessEvent::query()->where('estate_id', $estate->id);

        $stats = [
            'residents' => (clone $userQuery)->where('role', 'resident')->count(),
            'guards' => (clone $userQuery)->where('role', 'guard')->count(),
            'pending_arrivals' => (clone $passQuery)->where('status', 'approved')->count(),
            'on_site' => (clone $passQuery)->where('status', 'checked_in')->count(),
            'walk_ins_today' => (clone $eventQuery)->whereDate('event_time', today())->where('entry_method', 'walk_in')->count(),
            'vehicles_today' => (clone $eventQuery)->whereDate('event_time', today())->where('entry_method', 'vehicle')->count(),
            'sms_enabled' => $estate->sms_enabled,
            'otp_channel' => $estate->default_otp_channel,
        ];

        $upcomingPasses = (clone $passQuery)
            ->with('host')
            ->whereIn('status', ['approved', 'pending'])
            ->where('scheduled_for', '>=', now()->subHour())
            ->orderBy('scheduled_for')
            ->limit(8)
            ->get();

        $recentEvents = (clone $eventQuery)
            ->with('visitorPass')
            ->latest('event_time')
            ->limit(8)
            ->get();

        return view('app.dashboard.estate-admin', compact('estate', 'stats', 'upcomingPasses', 'recentEvents'));
    }

    private function gateDashboard(User $user): View
    {
        $estate = $user->estate;
        abort_unless($estate, 403);

        VisitorPass::expireOverduePasses($estate->id);

        $passQuery = VisitorPass::query()->where('estate_id', $estate->id);

        $stats = [
            'expected_today' => (clone $passQuery)
                ->whereDate('scheduled_for', today())
                ->whereIn('status', ['approved', 'pending', 'checked_in'])
                ->count(),
            'awaiting_arrival' => (clone $passQuery)
                ->where('status', 'approved')
                ->whereDate('scheduled_for', today())
                ->count(),
            'awaiting_approval' => (clone $passQuery)
                ->where('status', 'pending')
                ->whereDate('scheduled_for', today())
                ->count(),
            'on_site' => (clone $passQuery)->where('status', 'checked_in')->count(),
            'checked_out_today' => (clone $passQuery)
                ->where('status', 'checked_out')
                ->whereDate('checked_out_at', today())
                ->count(),
        ];

        $queue = (clone $passQuery)
            ->with('host')
            ->where(function ($query) {
                $query->whereDate('scheduled_for', today())
                    ->orWhere('status', 'checked_in');
            })
            ->whereIn('status', ['approved', 'pending', 'checked_in'])
            ->orderByRaw("CASE status WHEN 'checked_in' THEN 1 WHEN 'approved' THEN 2 WHEN 'pending' THEN 3 ELSE 4 END")
            ->orderBy('scheduled_for')
            ->limit(20)
            ->get();

        $recentEvents = AccessEvent::query()
            ->where('estate_id', $estate->id)
            ->with('visitorPass')
            ->latest('event_time')
            ->limit(8)
            ->get();

        return view('app.dashboard.gate', compact('estate', 'stats', 'queue', 'recentEvents'));
    }

    private function residentDashboard(User $user): View
    {
        $passQuery = VisitorPass::query()->where('host_user_id', $user->id);

        $stats = [
            'my_passes' => (clone $passQuery)->count(),
            'upcoming' => (clone $passQuery)->whereIn('status', ['approved', 'pending'])->count(),
            'on_site' => (clone $passQuery)->where('status', 'checked_in')->count(),
        ];

        $recentPasses = (clone $passQuery)
            ->with('estate')
            ->latest('scheduled_for')
            ->limit(8)
            ->get();

        return view('app.dashboard.resident', compact('stats', 'recentPasses'));
    }
}
