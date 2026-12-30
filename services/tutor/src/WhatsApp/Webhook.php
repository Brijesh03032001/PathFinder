<?php

declare(strict_types=1);

namespace Tutor\WhatsApp;

use Tutor\Bot\Bot;
use Tutor\Store\StateStore;

/** Verifies and processes Meta WhatsApp Cloud API webhook calls. */
final class Webhook
{
    public function __construct(
        private readonly string $verifyToken,
        private readonly string $appSecret,
        private readonly Bot $bot,
        private readonly Messenger $messenger,
        private readonly StateStore $store,
    ) {
    }

    /** Handles the one-time subscription handshake. Returns the challenge to echo, or null to refuse. */
    public function verify(?string $mode, ?string $token, ?string $challenge): ?string
    {
        if ($this->verifyToken === '' || $mode !== 'subscribe' || $token === null || $challenge === null) {
            return null;
        }

        return hash_equals($this->verifyToken, $token) ? $challenge : null;
    }

    /** Fails closed: with no app secret configured, no request is trusted. */
    public function signatureValid(string $rawBody, ?string $header): bool
    {
        if ($this->appSecret === '' || $header === null || !str_starts_with($header, 'sha256=')) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $this->appSecret), substr($header, 7));
    }

    /** @return int number of messages answered */
    public function handle(string $rawBody): int
    {
        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            return 0;
        }

        $answered = 0;
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                foreach ($change['value']['messages'] ?? [] as $message) {
                    $from = $message['from'] ?? null;
                    $id = $message['id'] ?? null;
                    $body = $message['text']['body'] ?? null;
                    if (!is_string($from) || !is_string($id) || !is_string($body) || ($message['type'] ?? '') !== 'text') {
                        continue;
                    }
                    // Meta retries deliveries it thinks failed. Answer each message id only once.
                    if (!$this->store->claim('wa:msg:' . $id, 86400)) {
                        continue;
                    }
                    try {
                        $this->messenger->sendText($from, $this->bot->reply($from, $body));
                        $answered++;
                    } catch (\Throwable $e) {
                        error_log('[tutor] whatsapp reply failed: ' . $e::class . ' ' . $e->getMessage());
                    }
                }
            }
        }

        return $answered;
    }
}
