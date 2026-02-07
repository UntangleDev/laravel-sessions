<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Events;

use Illuminate\Contracts\Auth\Authenticatable;

class SessionLimitReached
{
    public function __construct(
        public Authenticatable $user,
        public int $maxActive,
        public string $eviction
    ) {
    }
}
