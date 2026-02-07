<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Support;

class UserAgentParser
{
    public function parse(?string $userAgent): string
    {
        if (!$userAgent) {
            return 'Unknown device';
        }

        $browser = $this->detectBrowser($userAgent);
        $os = $this->detectOs($userAgent);

        if ($browser && $os) {
            return $browser . ' on ' . $os;
        }

        return $browser ?: ($os ?: 'Unknown device');
    }

    private function detectBrowser(string $ua): ?string
    {
        $map = [
            'Edg/' => 'Edge',
            'OPR/' => 'Opera',
            'Chrome/' => 'Chrome',
            'Firefox/' => 'Firefox',
            'Safari/' => 'Safari',
        ];

        foreach ($map as $needle => $label) {
            if (str_contains($ua, $needle)) {
                $version = $this->extractVersion($ua, $needle);
                return $version ? $label . ' ' . $version : $label;
            }
        }

        return null;
    }

    private function detectOs(string $ua): ?string
    {
        $map = [
            'Windows NT' => 'Windows',
            'Mac OS X' => 'macOS',
            'Android' => 'Android',
            'iPhone OS' => 'iOS',
            'iPad; CPU OS' => 'iPadOS',
            'Linux' => 'Linux',
        ];

        foreach ($map as $needle => $label) {
            if (str_contains($ua, $needle)) {
                if ($needle === 'Linux') {
                    return $label;
                }

                $version = $this->extractOsVersion($ua, $needle);
                return $version ? $label . ' ' . $version : $label;
            }
        }

        return null;
    }

    private function extractVersion(string $ua, string $token): ?string
    {
        $pattern = '/' . preg_quote($token, '/') . '([0-9._]+)/';
        if (preg_match($pattern, $ua, $matches)) {
            return str_replace('_', '.', $matches[1]);
        }

        return null;
    }

    private function extractOsVersion(string $ua, string $token): ?string
    {
        $pattern = '/' . preg_quote($token, '/') . '[^0-9]*([0-9_\.]+)/';
        if (preg_match($pattern, $ua, $matches)) {
            return str_replace('_', '.', $matches[1]);
        }

        return null;
    }
}
