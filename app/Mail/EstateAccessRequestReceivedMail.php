<?php

namespace App\Mail;

use App\Models\EstateAccessRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EstateAccessRequestReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public EstateAccessRequest $accessRequest) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'We received your Secure Pass access request',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.estate-access-request-received',
            with: [
                'request' => $this->accessRequest,
            ],
        );
    }
}
