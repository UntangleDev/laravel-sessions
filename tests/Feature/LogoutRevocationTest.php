<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Tests\Feature;

use Illuminate\Auth\Events\Logout;
use UntangleDev\LaravelSessions\Contracts\CurrentSessionIdResolver;
use UntangleDev\LaravelSessions\Models\Session;
use UntangleDev\LaravelSessions\Tests\Fixtures\FakeCurrentSessionIdResolver;
use UntangleDev\LaravelSessions\Tests\Fixtures\User;
use UntangleDev\LaravelSessions\Tests\TestCase;

class LogoutRevocationTest extends TestCase
{
    public function test_logout_event_revokes_current_session(): void
    {
        $this->app->singleton(CurrentSessionIdResolver::class, fn () => new FakeCurrentSessionIdResolver());
        FakeCurrentSessionIdResolver::$id = 'logout-1';

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'logout@example.com',
            'password' => 'secret',
        ]);

        Session::query()->create([
            'session_id' => 'logout-1',
            'user_id' => $user->id,
        ]);

        event(new Logout('web', $user));

        $this->assertDatabaseMissing('session_metadata', ['session_id' => 'logout-1']);
    }

    public function test_logout_revocation_can_be_disabled(): void
    {
        config()->set('laravel-sessions.tracking.revoke_on_logout', false);

        $this->app->singleton(CurrentSessionIdResolver::class, fn () => new FakeCurrentSessionIdResolver());
        FakeCurrentSessionIdResolver::$id = 'logout-2';

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'logout2@example.com',
            'password' => 'secret',
        ]);

        Session::query()->create([
            'session_id' => 'logout-2',
            'user_id' => $user->id,
        ]);

        event(new Logout('web', $user));

        $this->assertDatabaseHas('session_metadata', ['session_id' => 'logout-2']);
    }
}
