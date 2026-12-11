<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Invitation d'un nouvel admin : lien pour choisir son mot de passe (valable 3 jours, usage unique).
 */
class InvitationAdmin extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nom,
        public string $invitePar,
        public string $agence,
        public string $email,
        public string $lien,
        public int $jours,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre accès administrateur Fly Logistics');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invitation-admin',
            text: 'emails.invitation-admin-texte',
        );
    }
}
