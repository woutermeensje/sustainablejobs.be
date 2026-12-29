<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Melding aan de beheerder bij een aanmelding voor job alerts of de nieuwsbrief. */
class AdminSignupMail extends Mailable
{
    public function __construct(public string $type, public string $name, public string $email, public array $details = [])
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nieuwe aanmelding '.strtolower($this->type).': '.$this->name,
            replyTo: [new Address($this->email, $this->name)],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin-signup');
    }
}
