<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Tests\Feature;

use Illuminate\Support\Carbon;
use UntangleDev\LaravelSessions\Models\DeviceTrust;
use UntangleDev\LaravelSessions\Models\Session;
use UntangleDev\LaravelSessions\Tests\Fixtures\User;
use UntangleDev\LaravelSessions\Tests\TestCase;

class DeviceTrustTest extends TestCase
{
    public function test_device_trust_persists_across_sessions(): void
    {
        config()->set('laravel-sessions.trust.scope', 'device');
        Carbon::setTestNow(Carbon::parse('2024-01-01 00:00:00'));

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'device@example.com',
            'password' => 'secret',
        ]);

        $sessionOne = Session::query()->create([
            'session_id' => 'dev-1',
            'user_id' => $user->id,
            'fingerprint' => 'fp-1',
        ]);

        Session::trust($sessionOne, 30);

        $this->assertDatabaseHas('session_device_trusts', [
            'user_id' => $user->id,
            'fingerprint' => 'fp-1',
        ]);

        $sessionTwo = Session::query()->create([
            'session_id' => 'dev-2',
            'user_id' => $user->id,
            'fingerprint' => 'fp-1',
        ]);

        $this->assertTrue($sessionTwo->isTrusted());

        Carbon::setTestNow();
    }

    public function test_untrust_clears_device_trust(): void
    {
        config()->set('laravel-sessions.trust.scope', 'device');

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'device2@example.com',
            'password' => 'secret',
        ]);

        $session = Session::query()->create([
            'session_id' => 'dev-3',
            'user_id' => $user->id,
            'fingerprint' => 'fp-2',
        ]);

        Session::trust($session, 30);
        Session::untrust($session);

        $this->assertDatabaseMissing('session_device_trusts', [
            'user_id' => $user->id,
            'fingerprint' => 'fp-2',
        ]);
    }

    public function test_session_scope_falls_back_to_session_trust(): void
    {
        config()->set('laravel-sessions.trust.scope', 'session');
        Carbon::setTestNow(Carbon::parse('2024-01-01 00:00:00'));

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'device3@example.com',
            'password' => 'secret',
        ]);

        $session = Session::query()->create([
            'session_id' => 'dev-4',
            'user_id' => $user->id,
            'fingerprint' => 'fp-3',
        ]);

        Session::trust($session, 30);
        $session->refresh();

        $this->assertTrue($session->isTrusted());
        $this->assertSame('2024-01-31 00:00:00', $session->trusted_until->toDateTimeString());

        Carbon::setTestNow();
    }
}
