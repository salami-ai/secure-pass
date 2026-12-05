<?php

namespace App\Mail;

use App\Models\EstateAccessRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EstateAccessRequestDecisionMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public EstateAccessRequest $accessRequest,
        public string $decision,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->decision === 'approved'
            ? 'Your Secure Pass estate access was approved'
            : 'Update on your Secure Pass access request';

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.estate-access-request-decision',
            with: [
                'request' => $this->accessRequest,
                'decision' => $this->decision,
                'loginUrl' => route('login'),
                'trialDays' => \App\Support\BillingPlans::trialDays(),
            ],
        );
    }
}
