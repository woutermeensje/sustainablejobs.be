<?php

namespace App\Mail;

use App\Models\Vacancy;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Bevestiging aan de plaatser dat de vacature binnen is. */
class JobPostingReceivedMail extends Mailable
{
    public function __construct(public Vacancy $vacancy)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('We have received your job: :title', ['title' => $this->vacancy->title]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.job-posting-received');
    }
}
