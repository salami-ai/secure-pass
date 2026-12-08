<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Estate;
use App\Support\AuditLogger;
use App\Support\BillingPlans;
use App\Support\EstateStaffInviter;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->isEstateAdmin() && $user->estate, 403);

        $estate = $user->estate;

        if ($estate->hasCompletedOnboarding()) {
            return redirect()->route('app.dashboard');
        }

        $estate->load(['gates', 'users']);

        return view('app.onboarding.show', [
            'estate' => $estate,
            'step' => $estate->onboardingStep(),
            'steps' => Estate::onboardingLabels(),
            'gates' => $estate->gates,
            'guards' => $estate->users->where('role', 'guard')->values(),
            'residents' => $estate->users->where('role', 'resident')->values(),
            'trialDays' => BillingPlans::trialDays(),
            'monthlyAmountLabel' => BillingPlans::formatAmount($estate->planAmountInKobo('month')),
            'annualAmountLabel' => BillingPlans::formatAmount($estate->planAmountInKobo('year')),
            'annualDiscountPercent' => BillingPlans::annualDiscountPercent(),
        ]);
    }

    public function saveEstate(Request $request, AuditLogger $audit): RedirectResponse
    {
        $estate = $this->estate($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['required', 'string', 'max:120'],
            'contact_phone' => ['required', 'string', 'max:40'],
            'contact_email' => ['required', 'email', 'max:180'],
            'default_otp_channel' => ['required', 'in:whatsapp,whatsapp_share,sms'],
            'whatsapp_enabled' => ['sometimes', 'boolean'],
            'allow_resident_whatsapp_share' => ['sometimes', 'boolean'],
            'sms_enabled' => ['sometimes', 'boolean'],
        ]);

        $phone = PhoneNumber::toE164($validated['contact_phone']) ?: $validated['contact_phone'];

        $payload = [
            ...$validated,
            'contact_phone' => $phone,
            'whatsapp_enabled' => $request->boolean('whatsapp_enabled'),
            'allow_resident_whatsapp_share' => $request->boolean('allow_resident_whatsapp_share'),
            'sms_enabled' => $request->boolean('sms_enabled'),
            'sms_billing_status' => $request->boolean('sms_enabled')
                ? ($estate->sms_billing_status === 'disabled' ? 'active' : $estate->sms_billing_status)
                : 'disabled',
        ];
        $changes = $audit->diff($estate, $payload);

        $estate->update($payload);

        $estate->advanceOnboarding('gates');

        $audit->record(
            $request->user(),
            'estate.onboarding_saved',
            'Saved estate details during setup',
            $estate->id,
            $estate,
            $changes,
        );

        return redirect()
            ->route('app.onboarding.show')
            ->with('status', 'Estate details saved. Next, confirm your gates.');
    }

    public function saveGates(Request $request, EstateStaffInviter $inviter, AuditLogger $audit): RedirectResponse
    {
        $estate = $this->estate($request);

        $validated = $request->validate([
            'gate_names' => ['required', 'array', 'min:1'],
            'gate_names.*' => ['nullable', 'string', 'max:80'],
        ]);

        $names = collect($validated['gate_names'])
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique(fn ($name) => mb_strtolower($name))
            ->values();

        if ($names->isEmpty()) {
            return back()->withErrors(['gate_names' => 'Add at least one gate, such as Main Gate.'])->withInput();
        }

        $keep = [];

        foreach ($names as $index => $name) {
            $gate = $inviter->createGate($estate, $name, $index);
            $keep[] = $gate->id;
        }

        $estate->gates()->whereNotIn('id', $keep)->delete();
        $estate->advanceOnboarding('team');

        $audit->record(
            $request->user(),
            'estate.gates_updated',
            'Updated gates: '.$names->join(', '),
            $estate->id,
            $estate,
        );

        return redirect()
            ->route('app.onboarding.show')
            ->with('status', 'Gates saved. Invite a guard so the desk can start checking visitors.');
    }

    public function saveTeam(Request $request, EstateStaffInviter $inviter, AuditLogger $audit): RedirectResponse
    {
        $estate = $this->estate($request);

        $validated = $request->validate([
            'guard_name' => ['nullable', 'string', 'max:120'],
            'guard_email' => ['nullable', 'email', 'max:180', Rule::unique('users', 'email')],
            'guard_phone' => ['nullable', 'string', 'max:40'],
            'guard_gate' => ['nullable', 'string', 'max:80'],
            'resident_name' => ['nullable', 'string', 'max:120'],
            'resident_email' => ['nullable', 'email', 'max:180', Rule::unique('users', 'email')],
            'resident_unit' => ['nullable', 'string', 'max:40'],
            'resident_phone' => ['nullable', 'string', 'max:40'],
        ]);

        $guardFilled = filled($validated['guard_name'] ?? null) || filled($validated['guard_email'] ?? null);
        $residentFilled = filled($validated['resident_name'] ?? null) || filled($validated['resident_email'] ?? null);

        if ($guardFilled) {
            $request->validate([
                'guard_name' => ['required', 'string', 'max:120'],
                'guard_email' => ['required', 'email', 'max:180', Rule::unique('users', 'email')],
            ]);
        }

        if ($residentFilled) {
            $request->validate([
                'resident_name' => ['required', 'string', 'max:120'],
                'resident_email' => ['required', 'email', 'max:180', Rule::unique('users', 'email')],
            ]);
        }

        $messages = [];

        if ($guardFilled) {
            $gateName = filled($validated['guard_gate'] ?? null)
                ? $validated['guard_gate']
                : $estate->gates()->value('name');

            $guard = $inviter->invite($estate, [
                'name' => $validated['guard_name'],
                'email' => $validated['guard_email'],
                'role' => 'guard',
                'phone' => $validated['guard_phone'] ?? null,
                'unit_number' => $gateName ?: 'Main Gate',
                'preferred_otp_channel' => $estate->default_otp_channel,
            ]);

            $audit->record(
                $request->user(),
                'user.invited',
                'Invited '.$guard->name.' ('.$guard->email.') as guard',
                $estate->id,
                $guard,
                [
                    'email' => ['from' => null, 'to' => $guard->email],
                    'role' => ['from' => null, 'to' => 'guard'],
                ],
            );

            $messages[] = 'Guard invite queued for '.$validated['guard_email'];
        }

        if ($residentFilled) {
            $resident = $inviter->invite($estate, [
                'name' => $validated['resident_name'],
                'email' => $validated['resident_email'],
                'role' => 'resident',
                'phone' => $validated['resident_phone'] ?? null,
                'unit_number' => $validated['resident_unit'] ?? null,
                'preferred_otp_channel' => $estate->default_otp_channel,
            ]);

            $audit->record(
                $request->user(),
                'user.invited',
                'Invited '.$resident->name.' ('.$resident->email.') as resident',
                $estate->id,
                $resident,
                [
                    'email' => ['from' => null, 'to' => $resident->email],
                    'role' => ['from' => null, 'to' => 'resident'],
                ],
            );

            $messages[] = 'Resident invite queued for '.$validated['resident_email'];
        }

        $estate->advanceOnboarding('billing');

        $status = $messages === []
            ? 'You can invite guards and residents anytime from Users. Review billing to finish setup.'
            : implode('. ', $messages).'.';

        return redirect()
            ->route('app.onboarding.show')
            ->with('status', $status);
    }

    public function complete(Request $request, AuditLogger $audit): RedirectResponse
    {
        $estate = $this->estate($request);
        $estate->advanceOnboarding('complete');

        $audit->record(
            $request->user(),
            'estate.onboarding_completed',
            $estate->name.' setup was completed',
            $estate->id,
            $estate,
        );

        return redirect()
            ->route('app.dashboard')
            ->with('status', $estate->name.' is ready. Invite more users anytime, and pay before the trial ends to keep access online.');
    }

    private function estate(Request $request): Estate
    {
        $user = $request->user();
        abort_unless($user?->isEstateAdmin() && $user->estate, 403);
        abort_if($user->estate->hasCompletedOnboarding(), 410, 'Onboarding is already complete.');

        return $user->estate;
    }
}
