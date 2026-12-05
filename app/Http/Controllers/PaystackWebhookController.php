<?php

namespace App\Http\Controllers;

use App\Services\PaystackBillingService;
use App\Services\PaystackFeeService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

class PaystackWebhookController extends Controller
{
    public function __invoke(Request $request, PaystackBillingService $billing, PaystackFeeService $fees): Response
    {
        $payload = $request->getContent();
        $signature = $request->header('x-paystack-signature');
        $data = $request->all();
        $reference = $data['data']['reference'] ?? null;

        try {
            if (is_string($reference) && str_starts_with($reference, 'spf_')) {
                if (! $fees->signatureIsValid($payload, $signature, $reference)) {
                    return response('Invalid signature', 401);
                }

                $fees->handleWebhook($data);

                return response('OK', 200);
            }

            if (! $billing->signatureIsValid($payload, $signature)) {
                return response('Invalid signature', 401);
            }

            $billing->handleWebhook($data);
        } catch (Throwable) {
            return response('Webhook handling failed', 422);
        }

        return response('OK', 200);
    }
}
