<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class AdminInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $inviteUrl,
        public readonly Carbon $expiresAt,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'CareQueue Admin Invitation',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin_invitation',
            with: [
                'inviteUrl' => $this->inviteUrl,
                'expiresAt' => $this->expiresAt,
            ],
        );
    }
}
