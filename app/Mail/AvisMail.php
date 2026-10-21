<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Mail d'une notification (App\Services\Notifier). */
class AvisMail extends Mailable
{
    public function __construct(public array $donnees, public User $destinataire) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '['.config('branding.name').'] '.$this->donnees['titre']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.avis');
    }
}
