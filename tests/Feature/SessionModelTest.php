<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Tests\Feature;

use UntangleDev\LaravelSessions\Contracts\GeoLocator;
use UntangleDev\LaravelSessions\Models\Session;
use UntangleDev\LaravelSessions\Tests\Fixtures\User;
use UntangleDev\LaravelSessions\Tests\TestCase;

class SessionModelTest extends TestCase
{
    public function test_resolve_location_persists_lookup(): void
    {
        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'loc@example.com',
            'password' => 'secret',
        ]);

        $this->app->bind(GeoLocator::class, fn () => new class implements GeoLocator {
            public function locate(string $ip): ?string
            {
                return 'Manchester, GB';
            }
        });

        $session = Session::query()->create([
            'session_id' => 'loc-1',
            'user_id' => $user->id,
            'ip_address' => '10.0.0.7',
        ]);

        $this->assertNull($session->location);
        $this->assertSame('Manchester, GB', $session->resolveLocation());

        $session->refresh();
        $this->assertSame('Manchester, GB', $session->location);
    }
}
