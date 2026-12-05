<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class PasswordResetMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $textBody,
        public string $htmlBody,
        public string $appName,
    ) {
        $this->onConnection('mongodb');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reset your ' . $this->appName . ' password',
            replyTo: [config('mail.from.address')],
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'emails.password-reset-html',
            text: 'emails.password-reset-text',
            with: [
                'htmlBody' => $this->htmlBody,
                'textBody' => $this->textBody,
            ],
        );
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Queued password reset email delivery failed.', [
            'exception' => $exception->getMessage(),
        ]);
    }
}
