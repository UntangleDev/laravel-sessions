<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Events;

use UntangleDev\LaravelSessions\Models\Session;

class SessionAnomalyDetected
{
    public function __construct(
        public Session $session,
        public ?string $previousFingerprint,
        public ?string $currentFingerprint
    ) {
    }
}
