<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Services\Geo;

use UntangleDev\LaravelSessions\Contracts\GeoLocator;

class NullLookup implements GeoLocator
{
    public function locate(string $ip): ?string
    {
        return null;
    }
}
