<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Services\Geo;

use GeoIp2\Database\Reader;
use UntangleDev\LaravelSessions\Contracts\GeoLocator;

class MaxMindLookup implements GeoLocator
{
    private ?string $databasePath;

    public function __construct(?string $databasePath)
    {
        $this->databasePath = $databasePath;
    }

    public function locate(string $ip): ?string
    {
        if (!$this->databasePath || !class_exists(Reader::class)) {
            return null;
        }

        try {
            $reader = new Reader($this->databasePath);
            $record = $reader->city($ip);

            $city = $record->city->name;
            $country = $record->country->isoCode;

            if ($city && $country) {
                return $city . ', ' . $country;
            }

            return $city ?: $country ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
