<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UserInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $setupUrl,
        public int $expiresInMinutes,
    ) {
        $this->user->loadMissing('estate');
    }

    public function envelope(): Envelope
    {
        $estateName = $this->user->estate?->name;
        $subject = $estateName
            ? "You're invited to {$estateName} on Secure Pass"
            : "You're invited to Secure Pass";

        return new Envelope(
            subject: $subject,
            from: new Address(
                config('mail.from.address'),
                $estateName ? "{$estateName} via Secure Pass" : config('mail.from.name', 'Secure Pass'),
            ),
            replyTo: $this->replyToAddresses(),
        );
    }

    public function content(): Content
    {
        $estate = $this->user->estate;
        $roleLabel = str($this->user->role)->replace('_', ' ')->headline()->toString();

        return new Content(
            markdown: 'mail.user-invitation',
            with: [
                'userName' => $this->user->name,
                'userEmail' => $this->user->email,
                'roleLabel' => $roleLabel,
                'estateName' => $estate?->name,
                'estateCity' => $estate ? trim(($estate->city ?? '').', '.($estate->state ?? ''), ', ') : null,
                'estateContactEmail' => $estate?->contact_email,
                'setupUrl' => $this->setupUrl,
                'expiresInMinutes' => $this->expiresInMinutes,
                'expiresLabel' => $this->expiresLabel(),
                'brandColor' => $estate?->branding_color ?: '#0d9488',
                'isPlatformInvite' => $this->user->isPlatformAdmin(),
                'isEstateAdminInvite' => $this->user->isEstateAdmin(),
            ],
        );
    }

    /**
     * @return list<Address>
     */
    private function replyToAddresses(): array
    {
        if ($this->user->isEstateAdmin() || $this->user->isPlatformAdmin()) {
            return [];
        }

        $email = $this->user->estate?->contact_email;

        if (! $email || strcasecmp($email, $this->user->email) === 0) {
            return [];
        }

        return [
            new Address($email, $this->user->estate->name.' Admin'),
        ];
    }

    private function expiresLabel(): string
    {
        if ($this->expiresInMinutes >= 1440) {
            $days = (int) round($this->expiresInMinutes / 1440);

            return $days.' '.($days === 1 ? 'day' : 'days');
        }

        return $this->expiresInMinutes.' minutes';
    }
}
