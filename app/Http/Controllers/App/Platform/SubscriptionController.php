<?php

namespace App\Http\Controllers\App\Platform;

use App\Http\Controllers\Controller;
use App\Models\Estate;
use App\Support\AuditLogger;
use App\Support\BillingPlans;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(Request $request): View
    {
        $estates = Estate::query()
            ->withCount(['users', 'visitorPasses'])
            ->when($request->filled('status'), fn ($query) => $query->where('subscription_status', $request->string('status')))
            ->when($request->filled('plan'), fn ($query) => $query->where('subscription_plan', $request->string('plan')))
            ->when($request->boolean('sms_only'), fn ($query) => $query->where('sms_enabled', true))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $summary = [
            'active' => Estate::query()->where('subscription_status', 'active')->count(),
            'trial' => Estate::query()->where('subscription_status', 'trial')->count(),
            'suspended' => Estate::query()->where('subscription_status', 'suspended')->count(),
            'sms_active' => Estate::query()->where('sms_enabled', true)->where('sms_billing_status', 'active')->count(),
            'sms_past_due' => Estate::query()->where('sms_billing_status', 'past_due')->count(),
        ];

        return view('app.platform.subscriptions', compact('estates', 'summary'));
    }

    public function update(Request $request, Estate $estate, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'subscription_plan' => ['required', 'in:starter,growth,enterprise'],
            'billing_interval' => ['required', 'in:month,year'],
            'subscription_status' => ['required', 'in:trial,active,suspended,cancelled'],
            'sms_enabled' => ['sometimes', 'boolean'],
            'sms_billing_status' => ['required', 'in:disabled,active,past_due'],
            'bulk_sms_enabled' => ['sometimes', 'boolean'],
            'elections_enabled' => ['sometimes', 'boolean'],
            'security_fees_enabled' => ['sometimes', 'boolean'],
            'max_units' => ['required', 'integer', 'min:1', 'max:100000'],
            'subscription_renews_at' => ['nullable', 'date'],
        ]);

        $smsEnabled = $request->boolean('sms_enabled');

        $payload = [
            ...$validated,
            'sms_enabled' => $smsEnabled,
            'sms_billing_status' => $smsEnabled ? $validated['sms_billing_status'] : 'disabled',
            'bulk_sms_enabled' => $request->boolean('bulk_sms_enabled'),
            'elections_enabled' => $request->boolean('elections_enabled'),
            'security_fees_enabled' => $request->boolean('security_fees_enabled'),
        ];

        if ($validated['subscription_status'] === 'trial' && ! $estate->trial_ends_at) {
            $payload['trial_ends_at'] = now()->addDays(BillingPlans::trialDays());
        }

        if ($validated['subscription_status'] === 'active') {
            $payload['subscription_renews_at'] = filled($validated['subscription_renews_at'] ?? null)
                ? $validated['subscription_renews_at']
                : ($estate->subscription_renews_at ?? BillingPlans::renewsAt($validated['billing_interval']));
        }

        $changes = $audit->diff($estate, $payload);
        $estate->update($payload);

        if ($changes !== []) {
            $audit->record(
                $request->user(),
                'estate.subscription_updated',
                'Updated subscription for '.$estate->name,
                $estate->id,
                $estate,
                $changes,
            );
        }

        return back()->with('status', $estate->name.' subscription updated.');
    }
}
