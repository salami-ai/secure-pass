@extends('layouts.admin')

@section('title', 'Security fees — Secure Pass')
@section('heading', 'My security fees')

@section('content')
    <div class="glass-card p-5">
        <div class="admin-table-wrap">
            <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Plan</th>
                            <th>Period</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Method</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($charges as $charge)
                            <tr>
                                <td>{{ $charge->plan?->name }}</td>
                                <td>{{ $charge->periodLabel() }}</td>
                                <td>{{ \App\Support\BillingPlans::formatAmount($charge->amount, $charge->currency) }}</td>
                                <td>{{ str($charge->status)->replace('_', ' ')->headline() }}</td>
                                <td>{{ $charge->paymentMethodLabel() }}</td>
                                <td>
                                    @if ($charge->isDue())
                                        <div class="admin-actions">
                                            @if ($charge->plan?->onlineCheckoutAvailable())
                                                <form method="POST" action="{{ route('resident.security-fees.checkout', $charge) }}">
                                                    @csrf
                                                    <button type="submit" class="btn-primary">Pay online</button>
                                                </form>
                                            @endif
                                            <button
                                                type="button"
                                                class="btn-secondary"
                                                data-modal-open="manual-payment-{{ $charge->id }}"
                                            >
                                                Manual Payment
                                            </button>
                                        </div>
                                    @elseif ($charge->isPendingReview())
                                        <p class="text-sm text-slate-400">Awaiting estate approval.</p>
                                        @if ($charge->pendingReviewPayment?->receipt_path)
                                            <x-action
                                                type="view"
                                                :href="route('resident.security-fees.payments.receipt', $charge->pendingReviewPayment)"
                                                label="View uploaded receipt"
                                                :show-label="true"
                                                target="_blank"
                                                rel="noopener"
                                            />
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                        <tr><td colspan="6">No security fee charges yet.</td></tr>
                        @endforelse
                    </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $charges->links() }}</div>
    </div>

    @foreach ($charges as $charge)
        @if ($charge->isDue())
            @php
                $periodLabel = \Illuminate\Support\Carbon::parse($charge->period.'-01')->format('F Y');
                $openManualPayment = (int) old('opened_charge_id') === (int) $charge->id;
            @endphp
            <dialog
                id="manual-payment-{{ $charge->id }}"
                class="app-modal"
                data-app-modal
                @if ($openManualPayment) data-open @endif
                aria-labelledby="manual-payment-title-{{ $charge->id }}"
            >
                <div class="app-modal__card">
                    <header class="app-modal__header">
                        <div>
                            <p class="app-modal__kicker">Manual payment</p>
                            <h2 id="manual-payment-title-{{ $charge->id }}" class="app-modal__title">Submit a payment receipt</h2>
                        </div>
                        <button type="button" class="app-modal__close" data-modal-close aria-label="Close">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-width="2" d="M6 6l12 12M18 6L6 18"/>
                            </svg>
                        </button>
                    </header>

                    <dl class="app-modal__summary">
                        <div>
                            <dt>Levy</dt>
                            <dd>{{ $charge->plan?->name ?? 'Security fee' }}</dd>
                        </div>
                        <div>
                            <dt>Period</dt>
                            <dd>{{ $periodLabel }}</dd>
                        </div>
                        <div>
                            <dt>Amount</dt>
                            <dd>{{ \App\Support\BillingPlans::formatAmount($charge->amount, $charge->currency) }}</dd>
                        </div>
                    </dl>

                    <p class="app-modal__hint">
                        Use this if you paid at the estate office, by transfer, or POS. Upload proof of payment and the office will confirm it before marking this levy as paid.
                    </p>

                    <form
                        method="POST"
                        action="{{ route('resident.security-fees.receipt', $charge) }}"
                        enctype="multipart/form-data"
                        class="contact-form"
                    >
                        @csrf
                        <input type="hidden" name="opened_charge_id" value="{{ $charge->id }}">
                        <label>
                            <span class="field-label--required">Payment method</span>
                            <select name="method" required>
                                <option value="transfer" @selected(old('method') === 'transfer')>Bank transfer</option>
                                <option value="cash" @selected(old('method') === 'cash')>Cash</option>
                                <option value="pos" @selected(old('method') === 'pos')>POS</option>
                                <option value="other" @selected(old('method') === 'other')>Other</option>
                            </select>
                            @error('method') <em>{{ $message }}</em> @enderror
                        </label>
                        <label>
                            <span class="field-label--required">Receipt</span>
                            <input type="file" name="receipt" accept=".jpg,.jpeg,.png,.webp,.pdf,image/*" required>
                            <small class="app-modal__help">JPG, PNG, WebP, or PDF. Maximum 5 MB.</small>
                            @error('receipt') <em>{{ $message }}</em> @enderror
                        </label>
                        <label>
                            <span>Notes</span>
                            <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Reference, teller number, or payer name">
                            @error('notes') <em>{{ $message }}</em> @enderror
                        </label>
                        <div class="app-modal__actions">
                            <button type="button" class="btn-secondary" data-modal-close>Cancel</button>
                            <button type="submit" class="btn-primary">Submit receipt</button>
                        </div>
                    </form>
                </div>
            </dialog>
        @endif
    @endforeach
@endsection
