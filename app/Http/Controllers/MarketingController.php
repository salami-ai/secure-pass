<?php

namespace App\Http\Controllers;

use App\Jobs\NotifyEstateAccessRequestSubmitted;
use App\Models\EstateAccessRequest;
use App\Support\BillingPlans;
use App\Support\PhoneNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MarketingController extends Controller
{
    public function home(): View
    {
        return view('marketing.home');
    }

    public function features(): View
    {
        return view('marketing.features');
    }

    public function pricing(): View
    {
        $annualDiscount = BillingPlans::annualDiscountPercent();

        $plans = [
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'monthly_price' => BillingPlans::formatAmount(BillingPlans::amountInKobo('starter', 'month')),
                'annual_price' => BillingPlans::formatAmount(BillingPlans::amountInKobo('starter', 'year')),
                'annual_monthly_equivalent' => BillingPlans::formatAmount(intdiv((int) BillingPlans::amountInKobo('starter', 'year'), 12)),
                'custom' => false,
                'description' => 'For smaller estates starting digital gate control.',
                'cta' => 'Start Starter',
                'featured' => false,
                'features' => [
                    'Up to 80 units',
                    'Walk-in & vehicle visitor passes',
                    'Resident WhatsApp share',
                    'Gate access event log',
                    '1 estate workspace',
                ],
            ],
            [
                'name' => 'Growth',
                'slug' => 'growth',
                'monthly_price' => BillingPlans::formatAmount(BillingPlans::amountInKobo('growth', 'month')),
                'annual_price' => BillingPlans::formatAmount(BillingPlans::amountInKobo('growth', 'year')),
                'annual_monthly_equivalent' => BillingPlans::formatAmount(intdiv((int) BillingPlans::amountInKobo('growth', 'year'), 12)),
                'custom' => false,
                'description' => 'For growing estates that need stronger day-to-day control.',
                'cta' => 'Choose Growth',
                'featured' => true,
                'features' => [
                    'Up to 250 units',
                    'Everything in Starter',
                    'WhatsApp Business OTP ready',
                    'Multi-gate activity tracking',
                    'Estate admin roles',
                    'Priority onboarding',
                ],
            ],
            [
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'monthly_price' => 'Custom',
                'annual_price' => 'Custom',
                'annual_monthly_equivalent' => null,
                'custom' => true,
                'description' => 'For multi-estate operators and large communities.',
                'cta' => 'Talk to sales',
                'featured' => false,
                'features' => [
                    'Unlimited units & estates',
                    'Everything in Growth',
                    'Custom branding',
                    'SLA & dedicated support',
                    'API & reporting exports',
                    'Optional SMS add-on billing',
                ],
            ],
        ];

        $addons = [
            [
                'name' => 'SMS delivery add-on',
                'price' => 'Usage-based',
                'detail' => 'Enable only when needed for guests without WhatsApp. Estates pay only for SMS volume used.',
            ],
            [
                'name' => 'Bulk SMS',
                'price' => '₦10,000/mo + usage',
                'detail' => 'Broadcast estate notices to residents from the admin workspace.',
            ],
            [
                'name' => 'EXCO election portal',
                'price' => '₦15,000/mo',
                'detail' => 'Run resident EXCO elections with positions, candidates, and one vote per resident.',
            ],
            [
                'name' => 'Security fee management',
                'price' => '₦20,000/mo',
                'detail' => 'Issue monthly security levies, record cash or transfer payments, and optionally collect online via Paystack.',
            ],
            [
                'name' => 'Extra gate devices',
                'price' => '₦8,000',
                'detail' => 'Per additional active gate profile beyond your plan allowance.',
            ],
        ];

        return view('marketing.pricing', compact('plans', 'addons', 'annualDiscount'));
    }

    public function privacy(): View
    {
        return view('marketing.privacy', [
            'updatedAt' => '19 August 2026',
        ]);
    }

    public function terms(): View
    {
        return view('marketing.terms', [
            'updatedAt' => '19 August 2026',
        ]);
    }

    public function contact(Request $request): View
    {
        return view('marketing.contact', [
            'selectedPlan' => $request->query('plan'),
            'selectedInterval' => BillingPlans::normalizeInterval((string) $request->query('interval', 'month')),
        ]);
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180'],
            'phone' => ['required', 'string', 'max:40'],
            'estate_name' => ['required', 'string', 'max:180'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['required', 'string', 'max:120'],
            'units' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'requested_plan' => ['required', Rule::in(['starter', 'growth', 'enterprise'])],
            'requested_billing_interval' => ['required', Rule::in(['month', 'year'])],
            'wants_sms_addon' => ['sometimes', 'boolean'],
            'message' => ['nullable', 'string', 'max:2000'],
            'source' => ['nullable', 'string', 'max:80'],
            'privacy_consent' => ['accepted'],
        ]);

        $pendingExists = EstateAccessRequest::query()
            ->where('status', 'pending')
            ->where(function ($query) use ($validated) {
                $query->where('contact_email', $validated['email'])
                    ->orWhere('estate_name', $validated['estate_name']);
            })
            ->exists();

        if ($pendingExists) {
            return redirect()
                ->route('contact')
                ->withInput()
                ->with('error', 'We already have a pending request for this email or estate name. Our team will follow up soon.');
        }

        $phone = filled($validated['phone'] ?? null)
            ? (PhoneNumber::toE164($validated['phone']) ?: $validated['phone'])
            : null;

        $accessRequest = EstateAccessRequest::create([
            'contact_name' => $validated['name'],
            'contact_email' => $validated['email'],
            'contact_phone' => $phone,
            'estate_name' => $validated['estate_name'],
            'city' => $validated['city'],
            'state' => $validated['state'],
            'approximate_units' => $validated['units'] ?? null,
            'requested_plan' => $validated['requested_plan'],
            'requested_billing_interval' => $validated['requested_billing_interval'],
            'wants_sms_addon' => $request->boolean('wants_sms_addon'),
            'message' => $validated['message'] ?? null,
            'status' => 'pending',
            'source' => $validated['source'] ?? 'contact',
        ]);

        NotifyEstateAccessRequestSubmitted::dispatch($accessRequest);

        return redirect()
            ->route('contact')
            ->with('status', 'Thanks '.$validated['name'].'. We received the request for '.$validated['estate_name'].' and emailed you a confirmation.');
    }
}
