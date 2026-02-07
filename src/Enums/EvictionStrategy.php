<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Enums;

enum EvictionStrategy: string
{
    case Oldest = 'oldest';
    case Prevent = 'prevent';

    public static function fromConfig(mixed $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));
            foreach (self::cases() as $case) {
                if ($case->value === $normalized) {
                    return $case;
                }
            }
        }

        return self::Oldest;
    }
}
