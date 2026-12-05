<?php

namespace App\Services;

use App\Models\Estate;
use App\Models\SecurityFeeCharge;
use App\Models\SecurityFeePayment;
use App\Models\User;
use App\Support\BillingPlans;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class PaystackFeeService
{
    public function isConfiguredFor(Estate $estate): bool
    {
        return $estate->hasPaystackCredentials();
    }

    public function initializeCharge(SecurityFeeCharge $charge, User $payer): SecurityFeePayment
    {
        $charge->loadMissing(['estate', 'plan']);
        $estate = $charge->estate;

        abort_unless($charge->isDue(), 422, 'This security fee is already settled.');
        abort_unless($charge->plan?->allow_online_payment, 422, 'Online payment is turned off for this levy.');
        abort_unless($charge->amount > 0, 422, 'No billable amount is configured.');
        abort_unless($estate && $this->isConfiguredFor($estate), 422, 'This estate has not added Paystack details yet.');

        $reference = 'spf_'.Str::lower(Str::random(18));

        $payment = SecurityFeePayment::create([
            'estate_id' => $charge->estate_id,
            'security_fee_charge_id' => $charge->id,
            'recorded_by' => $payer->id,
            'amount' => $charge->amount,
            'currency' => $charge->currency ?: BillingPlans::currency(),
            'method' => 'online',
            'status' => 'pending',
            'provider' => 'paystack',
            'reference' => $reference,
            'meta' => [
                'payer_email' => $payer->email,
                'period' => $charge->period,
                'estate_id' => $estate->id,
            ],
        ]);

        try {
            $response = $this->client($estate)->post('/transaction/initialize', [
                'email' => $payer->email,
                'amount' => $charge->amount,
                'currency' => $payment->currency,
                'reference' => $reference,
                'callback_url' => route('fees.callback'),
                'metadata' => [
                    'type' => 'security_fee',
                    'estate_id' => $estate->id,
                    'estate_name' => $estate->name,
                    'charge_id' => $charge->id,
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
                'Could not reach Paystack right now. Check your internet connection and try again, or use Manual Payment.'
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

    public function verifyAndSettle(string $reference): SecurityFeePayment
    {
        $payment = SecurityFeePayment::query()
            ->with(['estate', 'charge'])
            ->where('reference', $reference)
            ->firstOrFail();

        if ($payment->isSuccessful()) {
            return $payment;
        }

        $estate = $payment->estate;
        abort_unless($estate && $this->isConfiguredFor($estate), 422, 'This estate has not added Paystack details yet.');

        try {
            $response = $this->client($estate)->get('/transaction/verify/'.rawurlencode($reference))->json();
        } catch (ConnectionException $e) {
            $payment->update([
                'meta' => array_merge($payment->meta ?? [], [
                    'error' => 'paystack_unreachable',
                    'error_message' => $e->getMessage(),
                ]),
            ]);

            throw new RuntimeException(
                'Could not reach Paystack to confirm this payment. Try again in a moment, or ask the estate office to verify it.'
            );
        }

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

        $metadataEstateId = (int) ($data['metadata']['estate_id'] ?? 0);
        if ($metadataEstateId !== 0 && $metadataEstateId !== (int) $payment->estate_id) {
            $payment->update([
                'status' => 'failed',
                'meta' => array_merge($payment->meta ?? [], ['verify' => $data, 'error' => 'estate_mismatch']),
            ]);

            throw new RuntimeException('Payment does not belong to this estate.');
        }

        return $this->markSuccessful($payment, $data);
    }

    public function handleWebhook(array $payload): ?SecurityFeePayment
    {
        $event = $payload['event'] ?? null;
        $data = $payload['data'] ?? [];
        $reference = $data['reference'] ?? null;

        if ($event !== 'charge.success' || ! is_string($reference) || ! str_starts_with($reference, 'spf_')) {
            return null;
        }

        return $this->verifyAndSettle($reference);
    }

    public function signatureIsValid(string $payload, ?string $signature, string $reference): bool
    {
        if ($signature === null || $signature === '') {
            return false;
        }

        $payment = SecurityFeePayment::query()
            ->with('estate')
            ->where('reference', $reference)
            ->first();

        $secret = (string) ($payment?->estate?->paystack_secret_key ?? '');

        if ($secret === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha512', $payload, $secret), $signature);
    }

    private function markSuccessful(SecurityFeePayment $payment, array $providerData): SecurityFeePayment
    {
        $payment->update([
            'status' => 'success',
            'paid_at' => now(),
            'provider_reference' => $providerData['id'] ?? $payment->provider_reference,
            'meta' => array_merge($payment->meta ?? [], ['verify' => $providerData]),
        ]);

        $payment->charge->markPaid($payment->paid_at);

        return $payment->fresh(['charge']);
    }

    private function client(Estate $estate): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('billing.paystack.base_url'), '/'))
            ->withToken((string) $estate->paystack_secret_key)
            ->acceptJson()
            ->asJson()
            ->connectTimeout(15)
            ->timeout(45);
    }
}
