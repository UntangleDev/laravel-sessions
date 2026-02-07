<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Events;

use UntangleDev\LaravelSessions\Models\Session;

class SessionStarted
{
    public function __construct(public Session $session)
    {
    }
}
