<?php

namespace App\Models;

use App\Casts\EncryptedPaystackSecret;
use App\Support\BillingPlans;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Estate extends Model
{
    use HasFactory;

    protected $hidden = [
        'paystack_secret_key',
    ];

    protected $fillable = [
        'name',
        'slug',
        'city',
        'state',
        'contact_phone',
        'contact_email',
        'subscription_plan',
        'billing_interval',
        'subscription_status',
        'trial_ends_at',
        'subscription_renews_at',
        'paystack_customer_code',
        'paystack_public_key',
        'paystack_secret_key',
        'max_units',
        'branding_color',
        'default_otp_channel',
        'whatsapp_enabled',
        'allow_resident_whatsapp_share',
        'sms_enabled',
        'sms_billing_status',
        'bulk_sms_enabled',
        'elections_enabled',
        'security_fees_enabled',
        'onboarding_step',
        'onboarding_completed_at',
    ];

    protected function casts(): array
    {
        return [
            'whatsapp_enabled' => 'boolean',
            'allow_resident_whatsapp_share' => 'boolean',
            'sms_enabled' => 'boolean',
            'bulk_sms_enabled' => 'boolean',
            'elections_enabled' => 'boolean',
            'security_fees_enabled' => 'boolean',
            'paystack_secret_key' => EncryptedPaystackSecret::class,
            'trial_ends_at' => 'datetime',
            'subscription_renews_at' => 'datetime',
            'onboarding_completed_at' => 'datetime',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function visitorPasses(): HasMany
    {
        return $this->hasMany(VisitorPass::class);
    }

    public function accessEvents(): HasMany
    {
        return $this->hasMany(AccessEvent::class);
    }

    public function otpVerifications(): HasMany
    {
        return $this->hasMany(OtpVerification::class);
    }

    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function gates(): HasMany
    {
        return $this->hasMany(Gate::class)->orderBy('sort_order')->orderBy('name');
    }

    public const ONBOARDING_STEPS = ['estate', 'gates', 'team', 'billing'];

    /**
     * @return array<string, string>
     */
    public static function onboardingLabels(): array
    {
        return [
            'estate' => 'Estate',
            'gates' => 'Gates',
            'team' => 'Team',
            'billing' => 'Billing',
        ];
    }

    public function hasCompletedOnboarding(): bool
    {
        return $this->onboarding_completed_at !== null;
    }

    public function onboardingStep(): string
    {
        $step = $this->onboarding_step ?: 'estate';

        return in_array($step, self::ONBOARDING_STEPS, true) ? $step : 'estate';
    }

    public function advanceOnboarding(string $nextStep): void
    {
        if ($nextStep === 'complete') {
            $this->forceFill([
                'onboarding_step' => 'complete',
                'onboarding_completed_at' => $this->onboarding_completed_at ?? now(),
            ])->save();

            return;
        }

        $this->forceFill([
            'onboarding_step' => in_array($nextStep, self::ONBOARDING_STEPS, true) ? $nextStep : $this->onboardingStep(),
        ])->save();
    }

    public function isOnTrial(): bool
    {
        return $this->subscription_status === 'trial';
    }

    public function isTrialExpired(): bool
    {
        return $this->isOnTrial()
            && $this->trial_ends_at !== null
            && $this->trial_ends_at->isPast();
    }

    public function hasOperationalAccess(): bool
    {
        if ($this->subscription_status === 'active') {
            return $this->subscription_renews_at === null || $this->subscription_renews_at->isFuture();
        }

        if ($this->subscription_status === 'trial') {
            return $this->trial_ends_at === null || $this->trial_ends_at->isFuture();
        }

        return false;
    }

    public function currentPeriodEndsAt(): ?\Illuminate\Support\Carbon
    {
        if ($this->isOnTrial()) {
            return $this->trial_ends_at;
        }

        return $this->subscription_renews_at;
    }

    public function subscriptionPeriodSummary(): ?string
    {
        $ends = $this->currentPeriodEndsAt();

        if ($ends === null) {
            return null;
        }

        if ($this->isOnTrial()) {
            return 'Trial ends '.$ends->format('M j, Y');
        }

        return 'Expires '.$ends->format('M j, Y');
    }

    public function isPaidPeriodExpired(): bool
    {
        return $this->subscription_status === 'active'
            && $this->subscription_renews_at !== null
            && $this->subscription_renews_at->isPast();
    }

    public function expirePaidIfOverdue(): bool
    {
        if (! $this->isPaidPeriodExpired()) {
            return false;
        }

        $this->forceFill([
            'subscription_status' => 'suspended',
        ])->save();

        return true;
    }

    public function expireIfOverdue(): bool
    {
        return $this->expireTrialIfOverdue() || $this->expirePaidIfOverdue();
    }

    public function expireTrialIfOverdue(): bool
    {
        if (! $this->isTrialExpired()) {
            return false;
        }

        $this->forceFill([
            'subscription_status' => 'suspended',
        ])->save();

        return true;
    }

    public static function expireOverdueTrials(): int
    {
        $count = 0;

        static::query()
            ->where('subscription_status', 'trial')
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<=', now())
            ->orderBy('id')
            ->each(function (self $estate) use (&$count): void {
                if ($estate->expireTrialIfOverdue()) {
                    $count++;
                }
            });

        static::query()
            ->where('subscription_status', 'active')
            ->whereNotNull('subscription_renews_at')
            ->where('subscription_renews_at', '<=', now())
            ->orderBy('id')
            ->each(function (self $estate) use (&$count): void {
                if ($estate->expirePaidIfOverdue()) {
                    $count++;
                }
            });

        return $count;
    }

    public function activatePaidSubscription(?\DateTimeInterface $renewsAt = null, ?string $interval = null): void
    {
        $interval = BillingPlans::normalizeInterval($interval ?? $this->billing_interval ?? 'month');
        $from = now();

        if (
            $renewsAt === null
            && $this->subscription_renews_at !== null
            && $this->subscription_renews_at->isFuture()
        ) {
            $from = $this->subscription_renews_at;
        }

        $this->forceFill([
            'subscription_status' => 'active',
            'billing_interval' => $interval,
            'trial_ends_at' => $this->trial_ends_at ?? now(),
            'subscription_renews_at' => $renewsAt ?? BillingPlans::renewsAt($interval, $from),
        ])->save();
    }

    public function planAmountInKobo(?string $interval = null): ?int
    {
        return BillingPlans::amountInKobo(
            $this->subscription_plan,
            $interval ?? $this->billing_interval ?? 'month',
        );
    }

    public function canSelfServePay(): bool
    {
        return BillingPlans::isSelfServe($this->subscription_plan)
            && in_array($this->subscription_status, ['trial', 'suspended', 'cancelled', 'active'], true);
    }

    public function hasPaystackCredentials(): bool
    {
        return filled($this->paystack_secret_key);
    }

    public function hasAddon(string $addon): bool
    {
        $flag = \App\Support\EstateAddons::flag($addon);

        return (bool) ($this->{$flag} ?? false);
    }

    public function elections(): HasMany
    {
        return $this->hasMany(Election::class);
    }

    public function smsCampaigns(): HasMany
    {
        return $this->hasMany(SmsCampaign::class);
    }

    public function securityFeePlans(): HasMany
    {
        return $this->hasMany(SecurityFeePlan::class);
    }

    public function securityFeeCharges(): HasMany
    {
        return $this->hasMany(SecurityFeeCharge::class);
    }
}
