<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Events;

class SessionRevoked
{
    public function __construct(public string $sessionId, public int|string|null $userId = null)
    {
    }
}
