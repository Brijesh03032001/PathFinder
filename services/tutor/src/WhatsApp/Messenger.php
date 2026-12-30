<?php

declare(strict_types=1);

namespace Tutor\WhatsApp;

interface Messenger
{
    public function sendText(string $to, string $body): void;
}
