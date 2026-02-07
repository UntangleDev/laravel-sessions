<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Events;

use UntangleDev\LaravelSessions\Models\Session;

class SessionInactivityDetected
{
    public function __construct(
        public Session $session,
        public bool $idleExceeded,
        public bool $maxAgeExceeded
    ) {
    }
}
