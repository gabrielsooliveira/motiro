<?php

namespace App\Mail;

use App\Models\Squad;
use App\Models\SquadInvitation;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SquadInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $inviteUrl;

    public function __construct(
        public Squad $squad,
        public SquadInvitation $invitation,
        public ?User $inviter = null,
        public string $plainToken = ''
    ) {
        $token = $plainToken ?: $invitation->token;
        $this->inviteUrl = url("/squads/invitations/{$token}");
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Convite para integrar o Squad {$this->squad->name} — Motirõ",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.squad-invitation',
            text: 'emails.squad-invitation-text',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
