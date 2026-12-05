<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use App\Services\PaystackBillingService;
use App\Support\BillingPlans;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class BillingController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->isEstateAdmin() && $user->estate_id, 403);

        $estate = $user->estate;
        $estate->expireIfOverdue();
        $estate->refresh();

        $payments = SubscriptionPayment::query()
            ->where('estate_id', $estate->id)
            ->latest()
            ->limit(10)
            ->get();

        $monthlyAmount = $estate->planAmountInKobo('month');
        $annualAmount = $estate->planAmountInKobo('year');
        $preferredInterval = BillingPlans::normalizeInterval($estate->billing_interval ?? 'month');

        return view('app.billing.show', [
            'estate' => $estate,
            'payments' => $payments,
            'monthlyAmountLabel' => BillingPlans::formatAmount($monthlyAmount),
            'annualAmountLabel' => BillingPlans::formatAmount($annualAmount),
            'annualDiscountPercent' => BillingPlans::annualDiscountPercent(),
            'preferredInterval' => $preferredInterval,
            'trialDays' => BillingPlans::trialDays(),
            'expiresAt' => $estate->currentPeriodEndsAt(),
            'canPay' => $estate->canSelfServePay(),
            'isActive' => $estate->subscription_status === 'active',
            'isRenewal' => $estate->subscription_status === 'active',
        ]);
    }

    public function checkout(Request $request, PaystackBillingService $billing): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->isEstateAdmin() && $user->estate_id, 403);

        $estate = $user->estate;
        $estate->expireIfOverdue();

        $validated = $request->validate([
            'interval' => ['required', 'in:month,year'],
        ]);

        try {
            $payment = $billing->initializePayment($estate, $user, $validated['interval']);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        abort_unless(filled($payment->authorization_url), 500, 'Checkout URL was not created.');

        return redirect()->away($payment->authorization_url);
    }

    public function callback(Request $request, PaystackBillingService $billing): RedirectResponse
    {
        $reference = $request->string('reference')->toString()
            ?: $request->string('trxref')->toString();

        if ($reference === '') {
            return redirect()
                ->route('login')
                ->with('error', 'Missing payment reference.');
        }

        try {
            $payment = $billing->verifyAndActivate($reference);
        } catch (RuntimeException $e) {
            $destination = $request->user()?->isEstateAdmin()
                ? route('app.billing.show')
                : route('login');

            return redirect($destination)->with('error', $e->getMessage());
        }

        $user = $request->user();

        if ($user?->isEstateAdmin() && (int) $user->estate_id === (int) $payment->estate_id) {
            return redirect()
                ->route('app.billing.show')
                ->with('status', 'Payment received. '.$payment->estate->name.' is paid through '.$payment->estate->subscription_renews_at?->format('M j, Y').'.');
        }

        return redirect()
            ->route('login')
            ->with('status', 'Payment received. Sign in to continue with your active Secure Pass subscription.');
    }
}
