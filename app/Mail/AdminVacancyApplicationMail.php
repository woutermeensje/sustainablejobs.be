<?php

namespace App\Mail;

use App\Models\VacancyResponse;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Melding aan de beheerder van een sollicitatie. */
class AdminVacancyApplicationMail extends Mailable
{
    public function __construct(public VacancyResponse $application)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nieuwe sollicitatie: '.$this->application->vacancy->title.' ('.$this->application->fullName().')',
            replyTo: [new Address($this->application->email, $this->application->fullName())],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin-vacancy-application', with: ['vacancy' => $this->application->vacancy]);
    }

    public function attachments(): array
    {
        return VacancyResponseMail::cvAttachments($this->application);
    }
}
