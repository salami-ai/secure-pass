<?php

namespace App\Http\Controllers\Resident;

use App\Http\Controllers\Controller;
use App\Models\AccessEvent;
use App\Models\VisitorPass;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VisitorPassController extends Controller
{
    public function index(Request $request): View
    {
        $resident = $request->user()->loadMissing('estate');

        $passes = VisitorPass::query()
            ->with(['estate', 'latestOtpVerification'])
            ->where('host_user_id', $resident->id)
            ->orderByDesc('scheduled_for')
            ->paginate(12);

        return view('resident.passes.index', compact('resident', 'passes'));
    }

    public function show(Request $request, VisitorPass $pass): View
    {
        $resident = $request->user();
        abort_unless($pass->host_user_id === $resident->id || $resident->isPlatformAdmin() || ($resident->isEstateAdmin() && $resident->estate_id === $pass->estate_id), 403);

        $pass->load(['estate', 'host', 'latestOtpVerification']);

        return view('resident.passes.show', compact('resident', 'pass'));
    }

    public function shareWhatsApp(Request $request, VisitorPass $pass, OtpService $otpService): RedirectResponse
    {
        $resident = $request->user();
        abort_unless($pass->host_user_id === $resident->id || $resident->isPlatformAdmin() || ($resident->isEstateAdmin() && $resident->estate_id === $pass->estate_id), 403);
        abort_unless($pass->isOpenForHostChanges(), 422, 'This pass can no longer be shared after check-in.');

        $verification = $otpService->prepareWhatsAppShare($pass);
        $shareUrl = $otpService->shareUrl($verification);

        AccessEvent::create([
            'estate_id' => $pass->estate_id,
            'visitor_pass_id' => $pass->id,
            'gate_name' => 'Resident App',
            'event_type' => 'whatsapp_share_prepared',
            'entry_method' => $pass->entry_method,
            'verified_by' => $resident->name,
            'event_time' => now(),
            'notes' => 'Resident prepared a WhatsApp share link for the visitor pass.',
        ]);

        if (blank($shareUrl)) {
            return redirect()
                ->route('resident.passes.show', $pass)
                ->with('error', 'Could not prepare the WhatsApp share link.');
        }

        return redirect()->away($shareUrl);
    }
}
