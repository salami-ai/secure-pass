<?php

namespace App\Services;

use App\Jobs\SendUserInvitationEmail;
use App\Mail\EstateAccessRequestDecisionMail;
use App\Models\Estate;
use App\Models\EstateAccessRequest;
use App\Models\User;
use App\Support\BillingPlans;
use App\Support\EstateStaffInviter;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class EstateAccessRequestService
{
    public function approve(EstateAccessRequest $request, User $reviewer, array $overrides = []): EstateAccessRequest
    {
        abort_unless($request->isPending(), 422, 'This access request has already been reviewed.');

        return DB::transaction(function () use ($request, $reviewer, $overrides) {
            $plan = $overrides['subscription_plan'] ?? $request->requested_plan;
            $interval = BillingPlans::normalizeInterval(
                $overrides['billing_interval'] ?? $request->requested_billing_interval ?? 'month'
            );
            $maxUnits = (int) ($overrides['max_units'] ?? $this->defaultMaxUnits($plan, $request->approximate_units));
            $phone = PhoneNumber::toE164($request->contact_phone ?? '') ?: ($request->contact_phone ?: '+2348000000000');

            $estate = Estate::create([
                'name' => $request->estate_name,
                'slug' => Str::slug($request->estate_name).'-'.Str::lower(Str::random(4)),
                'city' => $request->city,
                'state' => $request->state,
                'contact_phone' => $phone,
                'contact_email' => $request->contact_email,
                'subscription_plan' => $plan,
                'billing_interval' => $interval,
                'subscription_status' => 'trial',
                'trial_ends_at' => now()->addDays(BillingPlans::trialDays()),
                'max_units' => $maxUnits,
                'branding_color' => '#14b8a6',
                'default_otp_channel' => 'whatsapp_share',
                'whatsapp_enabled' => true,
                'allow_resident_whatsapp_share' => true,
                'sms_enabled' => (bool) $request->wants_sms_addon,
                'sms_billing_status' => $request->wants_sms_addon ? 'active' : 'disabled',
                'onboarding_step' => 'estate',
                'onboarding_completed_at' => null,
            ]);

            app(EstateStaffInviter::class)->createGate($estate, 'Main Gate');

            $admin = User::create([
                'estate_id' => $estate->id,
                'name' => $request->contact_name,
                'email' => $request->contact_email,
                'phone' => $phone,
                'whatsapp_number' => $phone,
                'unit_number' => 'Admin',
                'role' => 'estate_admin',
                'preferred_otp_channel' => 'whatsapp',
                'password' => Str::password(32),
                'password_set_at' => null,
            ]);

            $request->update([
                'status' => 'approved',
                'admin_notes' => $overrides['admin_notes'] ?? $request->admin_notes,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'estate_id' => $estate->id,
                'estate_admin_user_id' => $admin->id,
            ]);

            SendUserInvitationEmail::dispatch($admin);

            Mail::to($request->contact_email)->queue(
                (new EstateAccessRequestDecisionMail($request->fresh(['estate']), 'approved'))
                    ->onQueue('mail')
            );

            return $request->fresh(['estate', 'estateAdmin', 'reviewer']);
        });
    }

    public function reject(EstateAccessRequest $request, User $reviewer, ?string $adminNotes = null): EstateAccessRequest
    {
        abort_unless($request->isPending(), 422, 'This access request has already been reviewed.');

        $request->update([
            'status' => 'rejected',
            'admin_notes' => $adminNotes,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);

        Mail::to($request->contact_email)->queue(
            (new EstateAccessRequestDecisionMail($request->fresh(), 'rejected'))
                ->onQueue('mail')
        );

        return $request->fresh(['reviewer']);
    }

    private function defaultMaxUnits(string $plan, ?int $approximateUnits): int
    {
        $planDefault = match ($plan) {
            'starter' => 80,
            'enterprise' => 1000,
            default => 250,
        };

        if ($approximateUnits && $approximateUnits > $planDefault) {
            return $approximateUnits;
        }

        return $planDefault;
    }
}
