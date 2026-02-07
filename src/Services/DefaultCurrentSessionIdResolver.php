<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Services;

use UntangleDev\LaravelSessions\Contracts\CurrentSessionIdResolver;

class DefaultCurrentSessionIdResolver implements CurrentSessionIdResolver
{
    public function resolve(): ?string
    {
        try {
            return app('session')->getId();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
