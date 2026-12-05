<?php

namespace App\Http\Controllers\Resident;

use App\Http\Controllers\Controller;
use App\Models\SecurityFeeCharge;
use App\Models\SecurityFeePayment;
use App\Services\PaystackFeeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class SecurityFeeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->isLiableForLevies() && $user->estate_id, 403);

        $charges = SecurityFeeCharge::query()
            ->where('estate_id', $user->estate_id)
            ->where('user_id', $user->id)
            ->with(['plan.estate', 'pendingReviewPayment', 'successfulPayment'])
            ->latest()
            ->paginate(12);

        return view('resident.security-fees.index', compact('charges'));
    }

    public function uploadReceipt(Request $request, SecurityFeeCharge $charge): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->isLiableForLevies() && (int) $user->id === (int) $charge->user_id, 403);
        abort_unless($charge->isDue(), 422, 'This security fee is not open for a new receipt.');

        $validated = $request->validate([
            'method' => ['required', 'in:transfer,cash,pos,other'],
            'notes' => ['nullable', 'string', 'max:500'],
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $path = $request->file('receipt')->store(
            'security-fee-receipts/'.$charge->estate_id.'/'.$charge->id,
            'local'
        );

        SecurityFeePayment::create([
            'estate_id' => $charge->estate_id,
            'security_fee_charge_id' => $charge->id,
            'recorded_by' => $user->id,
            'amount' => $charge->amount,
            'currency' => $charge->currency,
            'method' => $validated['method'],
            'status' => 'pending',
            'provider' => 'receipt',
            'notes' => $validated['notes'] ?? null,
            'receipt_path' => $path,
        ]);

        $charge->markPendingReview();

        return back()->with('status', 'Receipt uploaded. The estate office will review it before marking this levy paid.');
    }

    public function receipt(Request $request, SecurityFeePayment $payment)
    {
        $user = $request->user();
        abort_unless($user?->isLiableForLevies() && (int) $user->id === (int) $payment->charge->user_id, 403);
        abort_unless(filled($payment->receipt_path) && \Illuminate\Support\Facades\Storage::disk('local')->exists($payment->receipt_path), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response($payment->receipt_path);
    }

    public function checkout(Request $request, SecurityFeeCharge $charge, PaystackFeeService $fees): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->isLiableForLevies() && (int) $user->id === (int) $charge->user_id, 403);

        try {
            $payment = $fees->initializeCharge($charge, $user);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        abort_unless(filled($payment->authorization_url), 500, 'Checkout URL was not created.');

        return redirect()->away($payment->authorization_url);
    }

    public function callback(Request $request, PaystackFeeService $fees): RedirectResponse
    {
        $reference = $request->string('reference')->toString()
            ?: $request->string('trxref')->toString();

        if ($reference === '') {
            return redirect()
                ->route('login')
                ->with('error', 'Missing payment reference.');
        }

        try {
            $payment = $fees->verifyAndSettle($reference);
        } catch (RuntimeException $e) {
            $destination = $request->user()?->isLiableForLevies()
                ? route('resident.security-fees.index')
                : route('login');

            return redirect($destination)->with('error', $e->getMessage());
        }

        $user = $request->user();

        if ($user?->isLiableForLevies() && (int) $user->id === (int) $payment->charge->user_id) {
            return redirect()
                ->route('resident.security-fees.index')
                ->with('status', 'Security fee payment received for '.$payment->charge->periodLabel().'.');
        }

        return redirect()
            ->route('login')
            ->with('status', 'Security fee payment received. Sign in to see your receipt.');
    }
}
