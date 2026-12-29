<?php

namespace App\Mail;

use App\Models\Vacancy;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Melding aan de plaatser dat de vacature online staat. */
class JobPostingPublishedMail extends Mailable
{
    public function __construct(public Vacancy $vacancy)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your job is online: :title', ['title' => $this->vacancy->title]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.job-posting-published');
    }
}
