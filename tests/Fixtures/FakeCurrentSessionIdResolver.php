<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Tests\Fixtures;

use UntangleDev\LaravelSessions\Contracts\CurrentSessionIdResolver;

class FakeCurrentSessionIdResolver implements CurrentSessionIdResolver
{
    public static ?string $id = null;

    public function resolve(): ?string
    {
        return self::$id;
    }
}
