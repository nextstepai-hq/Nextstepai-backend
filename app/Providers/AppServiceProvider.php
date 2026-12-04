<?php

namespace App\Providers;

use App\Services\PracticeTaskService;
use App\Session\MongoSessionHandler;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Session\EncryptedStore;
use Illuminate\Session\Store;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Session;
use Laravel\Sanctum\Sanctum;
use App\Models\PersonalAccessToken;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PracticeTaskService::class, fn () => new PracticeTaskService());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Use our custom MongoDB-backed PersonalAccessToken model
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        Session::extend('database', function (Application $app) {
            $config = $app['config']['session'];
            $connection = $app['db']->connection($config['connection'] ?? null);
            $handler = $connection->getDriverName() === 'mongodb'
                ? new MongoSessionHandler($connection, $config['table'], $config['lifetime'], $app)
                : new DatabaseSessionHandler($connection, $config['table'], $config['lifetime'], $app);

            if ($config['encrypt']) {
                return new EncryptedStore(
                    $config['cookie'],
                    $handler,
                    $app['encrypter'],
                    null,
                    $config['serialization'] ?? 'php'
                );
            }

            return new Store(
                $config['cookie'],
                $handler,
                null,
                $config['serialization'] ?? 'php'
            );
        });
    }
}
