<?php

namespace App\Mail;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/**
 * Sends mail through the Gmail API over HTTPS (port 443).
 * Hosts such as Render block outgoing SMTP, so this is the way out for a Gmail sender.
 * It needs an OAuth client and a refresh token with the gmail.send scope.
 */
class GmailTransport extends AbstractTransport
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const SEND_URL = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/send';

    public function __construct(
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly string $refreshToken,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $raw = rtrim(strtr(base64_encode($message->toString()), '+/', '-_'), '=');

        $response = Http::withToken($this->accessToken())->timeout(20)->post(self::SEND_URL, ['raw' => $raw]);

        if ($response->status() === 401) {
            Cache::forget($this->cacheKey());
            $response = Http::withToken($this->accessToken())->timeout(20)->post(self::SEND_URL, ['raw' => $raw]);
        }

        if ($response->failed()) {
            // Only Google's own error text is reported; no token or secret is ever included.
            throw new TransportException('Gmail API refused the message: '.($response->json('error.message') ?? 'HTTP '.$response->status()));
        }
    }

    private function accessToken(): string
    {
        return Cache::remember($this->cacheKey(), 3000, function () {
            $response = Http::asForm()->timeout(20)->post(self::TOKEN_URL, [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'refresh_token' => $this->refreshToken,
                'grant_type' => 'refresh_token',
            ]);

            if ($response->failed() || ! $response->json('access_token')) {
                throw new TransportException('Gmail sign-in failed: '.($response->json('error_description') ?? $response->json('error') ?? 'HTTP '.$response->status()));
            }

            return $response->json('access_token');
        });
    }

    private function cacheKey(): string
    {
        return 'gmail-access-token:'.sha1($this->refreshToken);
    }

    public function __toString(): string
    {
        return 'gmail-api';
    }
}
