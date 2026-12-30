<?php

declare(strict_types=1);

namespace Tutor\Tests;

use Tutor\WhatsApp\Messenger;

final class FakeMessenger implements Messenger
{
    /** @var list<array{0:string,1:string}> */
    public array $sent = [];

    public function sendText(string $to, string $body): void
    {
        $this->sent[] = [$to, $body];
    }
}
