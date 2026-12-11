<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Lien « mot de passe oublié » (valable 30 minutes, usage unique).
 * Envoyé en arrière-plan : la page n'attend pas le serveur mail.
 */
class ReinitialisationMotDePasse extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nom,
        public string $lien,
        public int $minutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre nouveau mot de passe Fly Logistics');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reinitialisation-mot-de-passe',
            text: 'emails.reinitialisation-mot-de-passe-texte',
        );
    }
}
