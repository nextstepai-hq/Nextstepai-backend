<?php

namespace App\Providers;

use App\Mail\Transport\BrevoApiTransport;
use App\Services\PracticeTaskService;
use App\Session\MongoSessionHandler;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Mail;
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

        // HTTPS mail driver for Brevo (see config/mail.php "brevo" and "failover").
        Mail::extend('brevo', fn (array $config) => new BrevoApiTransport(
            (string) ($config['key'] ?? ''),
            (int) ($config['timeout'] ?? 15),
        ));

        Session::extend('database', function (Application $app): \SessionHandlerInterface {
            $config = $app['config']['session'];
            $connection = $app['db']->connection($config['connection'] ?? null);

            return $connection->getDriverName() === 'mongodb'
                ? new MongoSessionHandler($connection, $config['table'], $config['lifetime'], $app)
                : new DatabaseSessionHandler($connection, $config['table'], $config['lifetime'], $app);
        });
    }
}
