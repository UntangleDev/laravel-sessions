<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Tests;

use Orchestra\Testbench\TestCase as OrchestraTestCase;
use UntangleDev\LaravelSessions\LaravelSessionsServiceProvider;
use UntangleDev\LaravelSessions\Tests\Fixtures\User;

class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [LaravelSessionsServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('session.driver', 'array');
        $app['config']->set('laravel-sessions.sessions.max_active', 5);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');
        $this->loadMigrationsFrom(__DIR__ . '/../src/Database/Migrations');
        $this->artisan('migrate')->run();
    }
}
