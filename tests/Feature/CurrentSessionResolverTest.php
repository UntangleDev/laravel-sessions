<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Tests\Feature;

use UntangleDev\LaravelSessions\Collections\SessionCollection;
use UntangleDev\LaravelSessions\Contracts\CurrentSessionIdResolver;
use UntangleDev\LaravelSessions\Models\Session;
use UntangleDev\LaravelSessions\Tests\Fixtures\FakeCurrentSessionIdResolver;
use UntangleDev\LaravelSessions\Tests\Fixtures\User;
use UntangleDev\LaravelSessions\Tests\TestCase;

class CurrentSessionResolverTest extends TestCase
{
    public function test_it_uses_custom_current_session_resolver(): void
    {
        $this->app->singleton(CurrentSessionIdResolver::class, fn () => new FakeCurrentSessionIdResolver());
        FakeCurrentSessionIdResolver::$id = 'custom-1';

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'resolver@example.com',
            'password' => 'secret',
        ]);

        $session = Session::query()->create([
            'session_id' => 'custom-1',
            'user_id' => $user->id,
        ]);

        $this->assertTrue($session->isCurrent());

        $collection = new SessionCollection([$session]);
        $this->assertSame($session->session_id, $collection->current()?->session_id);
    }

    public function test_it_handles_missing_current_session(): void
    {
        $this->app->singleton(CurrentSessionIdResolver::class, fn () => new FakeCurrentSessionIdResolver());
        FakeCurrentSessionIdResolver::$id = null;

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'resolver2@example.com',
            'password' => 'secret',
        ]);

        $session = Session::query()->create([
            'session_id' => 'custom-2',
            'user_id' => $user->id,
        ]);

        $this->assertFalse($session->isCurrent());

        $collection = new SessionCollection([$session]);
        $this->assertNull($collection->current());
    }
}
