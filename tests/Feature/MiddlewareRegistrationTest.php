<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Tests\Feature;

use Illuminate\Support\Arr;
use UntangleDev\LaravelSessions\Http\Middleware\TrackSessions;
use UntangleDev\LaravelSessions\Tests\TestCase;

class MiddlewareRegistrationTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('laravel-sessions.middleware.auto_register', false);
    }

    public function test_auto_register_can_be_disabled(): void
    {
        $router = $this->app['router'];
        $groups = method_exists($router, 'getMiddlewareGroups') ? $router->getMiddlewareGroups() : [];
        $web = $groups['web'] ?? [];

        $this->assertFalse(in_array(TrackSessions::class, Arr::wrap($web), true));
    }
}
