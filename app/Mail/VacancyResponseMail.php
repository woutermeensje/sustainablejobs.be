<?php

namespace App\Mail;

use App\Models\VacancyResponse;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** De sollicitatie zelf, naar de contactpersoon van de vacature. */
class VacancyResponseMail extends Mailable
{
    public function __construct(public VacancyResponse $application)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('New application for :title', ['title' => $this->application->vacancy->title]),
            replyTo: [new Address($this->application->email, $this->application->fullName())],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.vacancy-response', with: ['vacancy' => $this->application->vacancy]);
    }

    public function attachments(): array
    {
        return self::cvAttachments($this->application);
    }

    /** @return list<Attachment> */
    public static function cvAttachments(VacancyResponse $application): array
    {
        return $application->hasCv()
            ? [Attachment::fromStorageDisk(config('filesystems.private_disk'), $application->cv_path)->as($application->cv_original_name ?: 'cv.pdf')]
            : [];
    }
}
