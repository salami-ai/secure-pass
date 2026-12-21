<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ElectionVoteReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $electionTitle,
        public string $recordedAt,
        public string $receiptCode,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your vote receipt for '.$this->electionTitle,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.election-vote-receipt',
        );
    }
}
