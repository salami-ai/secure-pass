<?php

namespace App\Services;

use App\Models\Estate;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Support\BillingPlans;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class PaystackBillingService
{
    public function isConfigured(): bool
    {
        return filled(config('billing.paystack.secret_key'));
    }

    public function initializePayment(Estate $estate, User $user, string $interval = 'month'): SubscriptionPayment
    {
        abort_unless($estate->canSelfServePay(), 422, 'This plan cannot be paid online. Contact Secure Pass support.');

        $interval = BillingPlans::normalizeInterval($interval);
        $amount = $estate->planAmountInKobo($interval);
        abort_unless($amount !== null && $amount > 0, 422, 'No billable amount is configured for this plan.');

        $reference = 'sp_'.Str::lower(Str::random(18));

        $payment = SubscriptionPayment::create([
            'estate_id' => $estate->id,
            'initiated_by' => $user->id,
            'plan' => $estate->subscription_plan,
            'interval' => $interval,
            'amount' => $amount,
            'currency' => BillingPlans::currency(),
            'status' => 'pending',
            'provider' => $this->isConfigured() ? 'paystack' : 'local',
            'reference' => $reference,
            'meta' => [
                'estate_name' => $estate->name,
                'payer_email' => $user->email,
                'interval' => $interval,
            ],
        ]);

        if (! $this->isConfigured()) {
            $payment->update([
                'authorization_url' => route('billing.callback', ['reference' => $reference]),
            ]);

            return $payment->fresh();
        }

        try {
            $response = $this->client()->post('/transaction/initialize', [
                'email' => $user->email,
                'amount' => $amount,
                'currency' => BillingPlans::currency(),
                'reference' => $reference,
                'callback_url' => route('billing.callback'),
                'metadata' => [
                    'estate_id' => $estate->id,
                    'estate_name' => $estate->name,
                    'plan' => $estate->subscription_plan,
                    'interval' => $interval,
                    'payment_id' => $payment->id,
                ],
            ])->json();
        } catch (ConnectionException $e) {
            $payment->update([
                'status' => 'failed',
                'meta' => array_merge($payment->meta ?? [], [
                    'error' => 'paystack_unreachable',
                    'error_message' => $e->getMessage(),
                ]),
            ]);

            throw new RuntimeException(
                'Could not reach Paystack right now. Check your internet connection and try again.'
            );
        }

        if (! ($response['status'] ?? false)) {
            $payment->update(['status' => 'failed']);

            throw new RuntimeException($response['message'] ?? 'Unable to start Paystack checkout.');
        }

        $payment->update([
            'authorization_url' => $response['data']['authorization_url'] ?? null,
            'provider_reference' => $response['data']['access_code'] ?? null,
            'meta' => array_merge($payment->meta ?? [], [
                'initialize' => $response['data'] ?? [],
            ]),
        ]);

        return $payment->fresh();
    }

    public function verifyAndActivate(string $reference): SubscriptionPayment
    {
        $payment = SubscriptionPayment::query()
            ->where('reference', $reference)
            ->firstOrFail();

        if ($payment->isSuccessful()) {
            return $payment;
        }

        if ($payment->provider === 'local' || ! $this->isConfigured()) {
            return $this->markSuccessful($payment, [
                'mode' => 'local',
                'verified_at' => now()->toIso8601String(),
            ]);
        }

        $response = $this->client()->get('/transaction/verify/'.rawurlencode($reference))->json();

        if (! ($response['status'] ?? false)) {
            $payment->update(['status' => 'failed']);

            throw new RuntimeException($response['message'] ?? 'Payment verification failed.');
        }

        $data = $response['data'] ?? [];
        $status = strtolower((string) ($data['status'] ?? ''));

        if ($status !== 'success') {
            $payment->update([
                'status' => $status === 'abandoned' ? 'abandoned' : 'failed',
                'meta' => array_merge($payment->meta ?? [], ['verify' => $data]),
            ]);

            throw new RuntimeException('Payment was not successful.');
        }

        if ((int) ($data['amount'] ?? 0) !== (int) $payment->amount) {
            $payment->update([
                'status' => 'failed',
                'meta' => array_merge($payment->meta ?? [], ['verify' => $data, 'error' => 'amount_mismatch']),
            ]);

            throw new RuntimeException('Payment amount mismatch.');
        }

        return $this->markSuccessful($payment, $data);
    }

    public function handleWebhook(array $payload): ?SubscriptionPayment
    {
        $event = $payload['event'] ?? null;
        $data = $payload['data'] ?? [];

        if ($event !== 'charge.success') {
            return null;
        }

        $reference = $data['reference'] ?? null;
        if (! is_string($reference) || $reference === '') {
            return null;
        }

        return $this->verifyAndActivate($reference);
    }

    public function signatureIsValid(string $payload, ?string $signature): bool
    {
        $secret = (string) config('billing.paystack.secret_key');

        if ($secret === '' || $signature === null || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha512', $payload, $secret), $signature);
    }

    private function markSuccessful(SubscriptionPayment $payment, array $providerData): SubscriptionPayment
    {
        $payment->update([
            'status' => 'success',
            'paid_at' => now(),
            'provider_reference' => $providerData['id'] ?? $payment->provider_reference,
            'meta' => array_merge($payment->meta ?? [], ['verify' => $providerData]),
        ]);

        $estate = $payment->estate;
        $interval = BillingPlans::normalizeInterval($payment->interval ?? 'month');
        $estate->activatePaidSubscription(null, $interval);

        if (! empty($providerData['customer']['customer_code'])) {
            $estate->forceFill([
                'paystack_customer_code' => $providerData['customer']['customer_code'],
            ])->save();
        }

        return $payment->fresh(['estate']);
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('billing.paystack.base_url'), '/'))
            ->withToken((string) config('billing.paystack.secret_key'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout(15)
            ->timeout(45);
    }
}
