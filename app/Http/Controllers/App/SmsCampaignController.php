<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Estate;
use App\Models\SmsCampaign;
use App\Services\SmsCampaignService;
use App\Services\SmsSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmsCampaignController extends Controller
{
    public function index(Request $request): View
    {
        $estate = $this->managedEstate($request);

        $campaigns = SmsCampaign::query()
            ->where('estate_id', $estate->id)
            ->latest()
            ->paginate(12);

        return view('app.sms-campaigns.index', compact('estate', 'campaigns'));
    }

    public function create(Request $request, SmsCampaignService $campaigns, SmsSender $sms): View
    {
        $estate = $this->managedEstate($request);

        return view('app.sms-campaigns.create', [
            'estate' => $estate,
            'residentCount' => $campaigns->recipients($estate, 'residents')->count(),
            'everyoneCount' => $campaigns->recipients($estate, 'everyone')->count(),
            'smsConfigured' => $sms->isConfigured(),
        ]);
    }

    public function store(Request $request, SmsCampaignService $campaigns): RedirectResponse
    {
        $estate = $this->managedEstate($request);
        $user = $request->user();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:480'],
            'audience' => ['required', 'in:residents,everyone'],
        ]);

        $campaign = SmsCampaign::create([
            'estate_id' => $estate->id,
            'created_by' => $user->id,
            'title' => $validated['title'],
            'body' => $validated['body'],
            'audience' => $validated['audience'],
            'status' => 'draft',
        ]);

        $campaigns->send($campaign);

        return redirect()
            ->route('app.sms-campaigns.show', $campaign)
            ->with('status', 'Bulk SMS sent to '.$campaign->sent_count.' recipients.');
    }

    public function show(Request $request, SmsCampaign $smsCampaign): View
    {
        $estate = $this->managedEstate($request);
        abort_unless((int) $smsCampaign->estate_id === (int) $estate->id, 403);

        $smsCampaign->load(['messages.user', 'creator']);

        return view('app.sms-campaigns.show', [
            'estate' => $estate,
            'campaign' => $smsCampaign,
        ]);
    }

    private function managedEstate(Request $request): Estate
    {
        $user = $request->user();
        abort_unless($user?->isEstateAdmin() && $user->estate_id, 403);

        return $user->estate;
    }
}
