<?php

namespace App\Http\Controllers\App\Platform;

use App\Http\Controllers\Controller;
use App\Models\AccessEvent;
use App\Models\Estate;
use App\Models\OtpVerification;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function __invoke(Request $request): View
    {
        $events = AccessEvent::query()
            ->with(['estate', 'visitorPass'])
            ->when($request->filled('estate_id'), fn ($query) => $query->where('estate_id', $request->integer('estate_id')))
            ->when($request->filled('event_type'), fn ($query) => $query->where('event_type', $request->string('event_type')))
            ->latest('event_time')
            ->paginate(20)
            ->withQueryString();

        $otpEvents = OtpVerification::query()
            ->with(['estate', 'visitorPass'])
            ->when($request->filled('estate_id'), fn ($query) => $query->where('estate_id', $request->integer('estate_id')))
            ->latest()
            ->limit(12)
            ->get();

        $estates = Estate::query()->orderBy('name')->get(['id', 'name']);

        return view('app.platform.activity', compact('events', 'otpEvents', 'estates'));
    }
}
