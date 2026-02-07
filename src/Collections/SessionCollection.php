<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Collections;

use Illuminate\Database\Eloquent\Collection;
use UntangleDev\LaravelSessions\Contracts\CurrentSessionIdResolver;
use UntangleDev\LaravelSessions\Models\Session;

class SessionCollection extends Collection
{
    public function current(): ?Session
    {
        $sessionId = app(CurrentSessionIdResolver::class)->resolve();
        if (!$sessionId) {
            return null;
        }

        return $this->firstWhere('session_id', $sessionId);
    }
}
