<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Tests\Unit;

use UntangleDev\LaravelSessions\Support\Fingerprint;
use UntangleDev\LaravelSessions\Tests\TestCase;

class FingerprintTest extends TestCase
{
    public function test_it_is_stable_for_same_inputs(): void
    {
        $one = Fingerprint::make('10.0.0.12', 'Agent');
        $two = Fingerprint::make('10.0.0.99', 'Agent');

        $this->assertSame($one, $two);
    }

    public function test_it_changes_with_user_agent(): void
    {
        $one = Fingerprint::make('10.0.0.12', 'Agent A');
        $two = Fingerprint::make('10.0.0.12', 'Agent B');

        $this->assertNotSame($one, $two);
    }
}
