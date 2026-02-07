<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions;

use Illuminate\Support\ServiceProvider;
use UntangleDev\LaravelSessions\Contracts\CurrentSessionIdResolver;
use UntangleDev\LaravelSessions\Contracts\GeoLocator;
use UntangleDev\LaravelSessions\Services\Geo\MaxMindLookup;
use UntangleDev\LaravelSessions\Services\Geo\NullLookup;
use UntangleDev\LaravelSessions\Services\DefaultCurrentSessionIdResolver;
use UntangleDev\LaravelSessions\Support\UserAgentParser;
use UntangleDev\LaravelSessions\Services\SessionManager;
use UntangleDev\LaravelSessions\Http\Middleware\TrackSessions;
use UntangleDev\LaravelSessions\Console\PruneSessionsCommand;
use UntangleDev\LaravelSessions\Console\RevokeSessionCommand;
use UntangleDev\LaravelSessions\Console\RevokeUserSessionsCommand;
use UntangleDev\LaravelSessions\Console\ListUserSessionsCommand;
use UntangleDev\LaravelSessions\Listeners\RevokeSessionOnLogout;
use Illuminate\Auth\Events\Logout;

class LaravelSessionsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/laravel-sessions.php', 'laravel-sessions');

        $this->app->singleton(UserAgentParser::class, fn () => new UserAgentParser());
        $this->app->singleton(SessionManager::class, fn ($app) => new SessionManager($app['db']));

        $this->app->singleton(CurrentSessionIdResolver::class, function ($app) {
            $resolver = $app['config']->get('laravel-sessions.current_session_resolver');
            if (is_string($resolver) && class_exists($resolver)) {
                return $app->make($resolver);
            }

            return new DefaultCurrentSessionIdResolver();
        });

        $this->app->singleton(GeoLocator::class, function ($app) {
            $config = $app['config']->get('laravel-sessions.geo', []);
            $driver = $config['driver'] ?? 'null';

            if ($driver === 'maxmind') {
                $path = $config['maxmind']['database_path'] ?? null;
                return new MaxMindLookup($path);
            }

            return new NullLookup();
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/laravel-sessions.php' => config_path('laravel-sessions.php'),
        ], 'laravel-sessions');

        $this->loadMigrationsFrom(__DIR__ . '/Database/Migrations');

        if ($this->app->bound('router')) {
            $router = $this->app['router'];
            $router->aliasMiddleware('sessions.track', TrackSessions::class);

            $auto = (bool) config('laravel-sessions.middleware.auto_register', true);
            $group = config('laravel-sessions.middleware.group', 'web');
            if ($auto && method_exists($router, 'pushMiddlewareToGroup')) {
                $router->pushMiddlewareToGroup($group, TrackSessions::class);
            }
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                RevokeSessionCommand::class,
                RevokeUserSessionsCommand::class,
                PruneSessionsCommand::class,
                ListUserSessionsCommand::class,
            ]);
        }

        if ($this->app->bound('events')) {
            $this->app['events']->listen(Logout::class, RevokeSessionOnLogout::class);
        }
    }
}
