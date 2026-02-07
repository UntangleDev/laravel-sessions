<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Events;

use Carbon\CarbonInterface;
use UntangleDev\LaravelSessions\Models\Session;

class DeviceTrusted
{
    public function __construct(public Session $session, public ?CarbonInterface $until = null)
    {
    }
}
