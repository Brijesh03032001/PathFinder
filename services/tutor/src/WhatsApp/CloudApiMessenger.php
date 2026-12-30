<?php

declare(strict_types=1);

namespace Tutor\WhatsApp;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/** Sends text replies through the Meta WhatsApp Cloud API. */
final class CloudApiMessenger implements Messenger
{
    public function __construct(
        private readonly ClientInterface $http,
        private readonly string $token,
        private readonly string $phoneId,
        private readonly string $apiVersion = 'v21.0',
    ) {
    }

    public function sendText(string $to, string $body): void
    {
        if ($this->token === '' || $this->phoneId === '') {
            throw new \RuntimeException('WhatsApp credentials are not configured');
        }
        try {
            $this->http->request('POST', "https://graph.facebook.com/{$this->apiVersion}/{$this->phoneId}/messages", [
                'headers' => ['Authorization' => 'Bearer ' . $this->token],
                'json' => [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => 'text',
                    'text' => ['body' => mb_strimwidth($body, 0, 4000, '…'), 'preview_url' => false],
                ],
                'timeout' => 10,
            ]);
        } catch (GuzzleException $e) {
            throw new \RuntimeException('WhatsApp send failed: ' . $e::class, 0, $e);
        }
    }
}
