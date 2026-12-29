<?php

namespace App\Mail;

use App\Models\Vacancy;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Nieuwe vacature voor de beheerder, met knoppen om goed te keuren of af te wijzen. */
class AdminVacancySubmittedMail extends Mailable
{
    public function __construct(public Vacancy $vacancy, public string $approveUrl, public string $rejectUrl)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nieuwe vacature: '.$this->vacancy->title.' ('.$this->vacancy->company_name.')',
            replyTo: [new Address($this->vacancy->contact_email, $this->vacancy->company_name)],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin-vacancy-submitted');
    }
}
