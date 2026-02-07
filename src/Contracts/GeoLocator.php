<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Contracts;

interface GeoLocator
{
    public function locate(string $ip): ?string;
}
