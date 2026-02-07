<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Support;

class IpSubnet
{
    public static function normalize(?string $ip): string
    {
        if (!$ip) {
            return 'unknown';
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            $parts[3] = '0';
            return implode('.', $parts) . '/24';
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $hextets = explode(':', $ip);
            $hextets = array_pad($hextets, 8, '0');
            $prefix = array_slice($hextets, 0, 4);
            return implode(':', $prefix) . '::/64';
        }

        return 'unknown';
    }
}
