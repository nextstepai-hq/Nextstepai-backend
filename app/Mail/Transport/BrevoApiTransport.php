<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

/**
 * Sends mail through Brevo's HTTPS API (port 443) instead of SMTP.
 *
 * Hosts such as Render's free tier block outbound SMTP ports (25/465/587),
 * so SMTP connections time out there; HTTPS is not blocked.
 *
 * Enable with MAIL_MAILER=brevo and BREVO_API_KEY=xkeysib-...
 * The MAIL_FROM_ADDRESS must be a sender verified in the Brevo account.
 */
class BrevoApiTransport extends AbstractTransport
{
    private const ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    public function __construct(
        private readonly string $apiKey,
        private readonly int $timeout = 15,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if ($this->apiKey === '') {
            throw new TransportException('BREVO_API_KEY is not configured.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $envelope = $message->getEnvelope();

        $sender = $email->getFrom()[0] ?? $envelope->getSender();
        $payload = [
            'sender' => $this->address($sender),
            'to' => array_map(fn (Address $a) => $this->address($a), $email->getTo() ?: $envelope->getRecipients()),
            'subject' => (string) $email->getSubject(),
        ];

        if ($html = $email->getHtmlBody()) {
            $payload['htmlContent'] = is_resource($html) ? stream_get_contents($html) : (string) $html;
        }
        if ($text = $email->getTextBody()) {
            $payload['textContent'] = is_resource($text) ? stream_get_contents($text) : (string) $text;
        }
        if (! isset($payload['htmlContent']) && ! isset($payload['textContent'])) {
            $payload['textContent'] = ' ';
        }
        if ($cc = $email->getCc()) {
            $payload['cc'] = array_map(fn (Address $a) => $this->address($a), $cc);
        }
        if ($bcc = $email->getBcc()) {
            $payload['bcc'] = array_map(fn (Address $a) => $this->address($a), $bcc);
        }
        if ($replyTo = $email->getReplyTo()) {
            $payload['replyTo'] = $this->address($replyTo[0]);
        }
        foreach ($email->getAttachments() as $attachment) {
            $payload['attachment'][] = [
                'name' => $attachment->getFilename() ?? 'attachment',
                'content' => base64_encode($attachment->getBody()),
            ];
        }

        try {
            $response = Http::withHeaders(['api-key' => $this->apiKey])
                ->acceptJson()
                ->timeout($this->timeout)
                ->post(self::ENDPOINT, $payload);
        } catch (\Throwable $e) {
            throw new TransportException('Could not reach the Brevo API: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            $detail = $response->json('message') ?? $response->body();
            throw new TransportException(sprintf('Brevo API rejected the email (HTTP %d): %s', $response->status(), $detail));
        }

        if ($messageId = $response->json('messageId')) {
            $message->setMessageId((string) $messageId);
        }
    }

    private function address(Address $address): array
    {
        return array_filter(['email' => $address->getAddress(), 'name' => $address->getName() ?: null]);
    }

    public function __toString(): string
    {
        return 'brevo+api://api.brevo.com';
    }
}
