<?php

namespace App\Mail;

use App\Models\VacancyResponse;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Bevestiging aan de sollicitant. */
class VacancyResponseConfirmationMail extends Mailable
{
    public function __construct(public VacancyResponse $application)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your application for :title has been sent', ['title' => $this->application->vacancy->title]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.vacancy-response-confirmation', with: ['vacancy' => $this->application->vacancy]);
    }
}
