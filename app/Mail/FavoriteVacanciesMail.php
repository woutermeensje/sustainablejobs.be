<?php

namespace App\Mail;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Lijst met bewaarde vacatures, op verzoek van de bezoeker. */
class FavoriteVacanciesMail extends Mailable
{
    public function __construct(public Collection $vacancies)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your saved jobs on Sustainablejobs.be'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.favorite-vacancies');
    }
}
