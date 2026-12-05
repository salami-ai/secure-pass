<?php

namespace App\Mail;

use App\Models\EstateAccessRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EstateAccessRequestAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public EstateAccessRequest $accessRequest,
        public string $reviewUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New estate access request: '.$this->accessRequest->estate_name,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.estate-access-request-admin',
            with: [
                'request' => $this->accessRequest,
                'reviewUrl' => $this->reviewUrl,
            ],
        );
    }
}
