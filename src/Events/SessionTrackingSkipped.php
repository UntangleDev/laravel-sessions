<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Events;

use Illuminate\Http\Request;

class SessionTrackingSkipped
{
    public function __construct(public Request $request, public string $reason)
    {
    }
}
