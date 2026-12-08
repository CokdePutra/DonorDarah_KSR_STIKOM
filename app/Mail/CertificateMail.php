<?php

namespace App\Mail;

use App\Models\Certificate;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CertificateMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Certificate $certificate)
    {
        $this->certificate->loadMissing('registration.event');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sertifikat '.$this->certificate->registration->event->name);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.certificate', with: [
            'certificate' => $this->certificate,
            'registration' => $this->certificate->registration,
            'link' => route('certificate.public.download', $this->certificate->token),
        ]);
    }

    public function attachments(): array
    {
        return [
            Attachment::fromStorageDisk('local', $this->certificate->file_path)
                ->as($this->certificate->downloadName())
                ->withMime('application/pdf'),
        ];
    }
}
