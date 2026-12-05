<?php

namespace Tests\Feature;

use App\Mail\PasswordResetMail;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetMailTest extends TestCase
{
    public function test_password_reset_mail_can_be_queued_with_text_and_html_content(): void
    {
        Mail::fake();

        $mail = new PasswordResetMail(
            'Reset link: https://example.com/reset-password',
            '<p>Reset your password</p>',
            'NextStep',
        );

        $this->assertStringContainsString('Reset your password', $mail->render());

        Mail::to('user@example.com')->queue($mail);

        Mail::assertQueued(PasswordResetMail::class, function (PasswordResetMail $mail): bool {
            return $mail->textBody === 'Reset link: https://example.com/reset-password'
                && $mail->htmlBody === '<p>Reset your password</p>'
                && $mail->appName === 'NextStep'
                && $mail->connection === 'mongodb';
        });
    }
}
