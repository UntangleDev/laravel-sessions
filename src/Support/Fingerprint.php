<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Support;

class Fingerprint
{
    public static function make(?string $ip, ?string $userAgent): string
    {
        $subnet = IpSubnet::normalize($ip);
        $ua = $userAgent ?? '';

        return hash('sha256', $subnet . '|' . $ua);
    }
}
