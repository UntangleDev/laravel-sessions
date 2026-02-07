<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Contracts;

interface CurrentSessionIdResolver
{
    public function resolve(): ?string;
}
