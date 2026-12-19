<?php

// BREVO_API_KEY may hold either kind of Brevo key; route it to the right mailer.
$brevoKey = trim((string) env('BREVO_API_KEY', ''));
$brevoSmtpKey = trim((string) env('BREVO_SMTP_KEY', ''));
if (str_starts_with($brevoKey, 'xsmtpsib-')) {
    $brevoSmtpKey = $brevoSmtpKey !== '' ? $brevoSmtpKey : $brevoKey;
    $brevoKey = '';
}
$brevoApiKey = $brevoKey;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    |
    | This option controls the default mailer that is used to send all email
    | messages unless another mailer is explicitly specified when sending
    | the message. All additional mailers can be configured within the
    | "mailers" array. Examples of each type of mailer are provided.
    |
    */

    'default' => env('MAIL_MAILER', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Mailer Configurations
    |--------------------------------------------------------------------------
    |
    | Here you may configure all of the mailers used by your application plus
    | their respective settings. Several examples have been configured for
    | you and you are free to add your own as your application requires.
    |
    | Laravel supports a variety of mail "transport" drivers that can be used
    | when delivering an email. You may specify which one you're using for
    | your mailers below. You may also add additional mailers if needed.
    |
    | Supported: "smtp", "sendmail", "mailgun", "ses", "ses-v2",
    |            "postmark", "resend", "log", "array",
    |            "failover", "roundrobin"
    |
    */

    'mailers' => [

        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 2525),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => (int) env('MAIL_TIMEOUT', 10),
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],

        'ses' => [
            'transport' => 'ses',
        ],

        'postmark' => [
            'transport' => 'postmark',
            // 'message_stream_id' => env('POSTMARK_MESSAGE_STREAM_ID'),
            // 'client' => [
            //     'timeout' => 5,
            // ],
        ],

        'resend' => [
            'transport' => 'resend',
        ],

        'sendmail' => [
            'transport' => 'sendmail',
            'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        // Tries each mailer in order until one sends. Default: Gmail SMTP, then
        // the Brevo HTTPS API, then Brevo SMTP on port 2525. Render's free tier
        // blocks SMTP ports 25/465/587, so a Brevo option sends the mail there.
        // A Brevo option is skipped when its credentials are missing.
        'failover' => [
            'transport' => 'failover',
            'mailers' => array_values(array_filter(
                array_map('trim', explode(',', (string) env('MAIL_FAILOVER_MAILERS', 'smtp,brevo,brevo_smtp'))),
                function (string $mailer) use ($brevoApiKey, $brevoSmtpKey) {
                    return match ($mailer) {
                        '' => false,
                        'brevo' => $brevoApiKey !== '',
                        'brevo_smtp' => $brevoSmtpKey !== '' && filled(env('BREVO_SMTP_LOGIN')),
                        default => true,
                    };
                }
            )),
            'retry_after' => 60,
        ],

        // Brevo transactional email over HTTPS (needs an API key: xkeysib-...).
        'brevo' => [
            'transport' => 'brevo',
            'key' => $brevoApiKey,
            'timeout' => (int) env('BREVO_TIMEOUT', 15),
        ],

        // Brevo SMTP relay (needs the SMTP key: xsmtpsib-... and the SMTP login).
        // Port 2525 is not blocked on Render's free tier.
        'brevo_smtp' => [
            'transport' => 'smtp',
            'host' => env('BREVO_SMTP_HOST', 'smtp-relay.brevo.com'),
            'port' => (int) env('BREVO_SMTP_PORT', 2525),
            'username' => env('BREVO_SMTP_LOGIN'),
            'password' => $brevoSmtpKey,
            'timeout' => (int) env('BREVO_TIMEOUT', 15),
        ],

        'roundrobin' => [
            'transport' => 'roundrobin',
            'mailers' => [
                'ses',
                'postmark',
            ],
            'retry_after' => 60,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Global "From" Address
    |--------------------------------------------------------------------------
    |
    | You may wish for all emails sent by your application to be sent from
    | the same address. Here you may specify a name and address that is
    | used globally for all emails that are sent by your application.
    |
    */

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => env('MAIL_FROM_NAME', 'Example'),
    ],

];
