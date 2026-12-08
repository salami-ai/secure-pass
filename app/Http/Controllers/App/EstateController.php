<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Estate;
use App\Support\AuditLogger;
use App\Support\BillingPlans;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EstateController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizePlatform($request);

        $estates = Estate::query()
            ->withCount(['users', 'visitorPasses'])
            ->orderBy('name')
            ->paginate(10);

        return view('app.estates.index', compact('estates'));
    }

    public function create(Request $request): View
    {
        $this->authorizePlatform($request);

        return view('app.estates.create');
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->authorizePlatform($request);

        $validated = $this->validated($request);
        $validated['slug'] = Str::slug($validated['name']).'-'.Str::lower(Str::random(4));

        if ($validated['subscription_status'] === 'trial') {
            $validated['trial_ends_at'] = now()->addDays(BillingPlans::trialDays());
        }

        if ($validated['subscription_status'] === 'active' && empty($validated['subscription_renews_at'])) {
            $validated['subscription_renews_at'] = BillingPlans::renewsAt($validated['billing_interval'] ?? 'month');
        }

        $validated['onboarding_step'] = 'complete';
        $validated['onboarding_completed_at'] = now();

        $estate = Estate::create($validated);

        $audit->record(
            $request->user(),
            'estate.created',
            'Created estate '.$estate->name,
            $estate->id,
            $estate,
            [
                'name' => ['from' => null, 'to' => $estate->name],
                'city' => ['from' => null, 'to' => $estate->city],
                'subscription_plan' => ['from' => null, 'to' => $estate->subscription_plan],
            ],
        );

        return redirect()->route('app.estates.index')->with('status', 'Estate created.');
    }

    public function show(Request $request, Estate $estate): View
    {
        $this->authorizeEstateAccess($request, $estate);

        $estate->loadCount(['users', 'visitorPasses', 'accessEvents']);
        $estate->load('gates');

        return view('app.estates.show', compact('estate'));
    }

    public function edit(Request $request, Estate $estate): View
    {
        $this->authorizeEstateManage($request, $estate);

        return view('app.estates.edit', compact('estate'));
    }

    public function update(Request $request, Estate $estate, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeEstateManage($request, $estate);

        $validated = $this->validated($request, $estate);
        $changes = $audit->diff($estate, $validated);
        $estate->update($validated);

        if ($changes !== []) {
            $audit->record(
                $request->user(),
                'estate.updated',
                'Updated '.$estate->name,
                $estate->id,
                $estate,
                $changes,
            );
        }

        return redirect()->route('app.estates.show', $estate)->with('status', 'Estate updated.');
    }

    public function destroy(Request $request, Estate $estate, AuditLogger $audit): RedirectResponse
    {
        $this->authorizePlatform($request);

        $audit->record(
            $request->user(),
            'estate.deleted',
            'Deleted estate '.$estate->name,
            $estate->id,
            $estate,
            [
                'name' => ['from' => $estate->name, 'to' => null],
            ],
        );

        $estate->delete();

        return redirect()->route('app.estates.index')->with('status', 'Estate deleted.');
    }

    private function validated(Request $request, ?Estate $estate = null): array
    {
        $actor = $request->user();
        $isPlatform = $actor?->isPlatformAdmin() ?? false;

        $rules = [
            'name' => ['required', 'string', 'max:160'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['required', 'string', 'max:120'],
            'contact_phone' => ['required', 'string', 'max:40'],
            'contact_email' => ['required', 'email', 'max:180'],
            'default_otp_channel' => ['required', 'in:whatsapp,whatsapp_share,sms'],
            'whatsapp_enabled' => ['sometimes', 'boolean'],
            'allow_resident_whatsapp_share' => ['sometimes', 'boolean'],
            'sms_enabled' => ['sometimes', 'boolean'],
            'paystack_public_key' => ['nullable', 'string', 'max:180'],
            'paystack_secret_key' => ['nullable', 'string', 'max:180'],
        ];

        if ($isPlatform) {
            $rules = [
                ...$rules,
                'subscription_plan' => ['required', 'in:starter,growth,enterprise'],
                'billing_interval' => ['required', 'in:month,year'],
                'subscription_status' => ['required', 'in:trial,active,suspended,cancelled'],
                'max_units' => ['required', 'integer', 'min:1', 'max:100000'],
                'subscription_renews_at' => ['nullable', 'date'],
                'branding_color' => ['nullable', 'string', 'max:20'],
                'sms_billing_status' => ['required', 'in:disabled,active,past_due'],
            ];
        }

        $validated = $request->validate($rules);

        $smsEnabled = $request->boolean('sms_enabled');

        $validated['whatsapp_enabled'] = $request->boolean('whatsapp_enabled');
        $validated['allow_resident_whatsapp_share'] = $request->boolean('allow_resident_whatsapp_share');
        $validated['sms_enabled'] = $smsEnabled;

        if (! filled($validated['paystack_secret_key'] ?? null)) {
            unset($validated['paystack_secret_key']);
        }

        if ($isPlatform) {
            $validated['branding_color'] = $request->input('branding_color', $estate?->branding_color ?? '#14b8a6');
            $validated['sms_billing_status'] = $smsEnabled
                ? $validated['sms_billing_status']
                : 'disabled';
        } else {
            $validated['sms_billing_status'] = $smsEnabled
                ? ($estate?->sms_billing_status === 'disabled' ? 'active' : ($estate?->sms_billing_status ?? 'active'))
                : 'disabled';
        }

        return $validated;
    }

    private function authorizePlatform(Request $request): void
    {
        abort_unless($request->user()?->isPlatformAdmin(), 403);
    }

    private function authorizeEstateAccess(Request $request, Estate $estate): void
    {
        $this->authorizeEstateManage($request, $estate);
    }

    private function authorizeEstateManage(Request $request, Estate $estate): void
    {
        $user = $request->user();

        abort_unless($user, 403);

        if ($user->isPlatformAdmin()) {
            return;
        }

        abort_unless(
            $user->isEstateAdmin()
                && $user->estate_id !== null
                && (int) $user->estate_id === (int) $estate->id,
            403
        );
    }
}
