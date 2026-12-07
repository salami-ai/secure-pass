<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ElectionVoteCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $code,
        public string $electionTitle,
        public string $estateName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your voting code for '.$this->electionTitle,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.election-vote-code',
            with: [
                'code' => $this->code,
                'electionTitle' => $this->electionTitle,
                'estateName' => $this->estateName,
            ],
        );
    }
}
