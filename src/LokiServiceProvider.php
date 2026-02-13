<?php

declare(strict_types=1);

namespace BureauPartners\LaravelLoki;

use Illuminate\Support\ServiceProvider;

class LokiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/loki.php', 'loki');

        // Register the custom log driver
        $this->app->make('log')->extend('loki', function ($app, array $config) {
            return (new LokiLoggerFactory())($config);
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/loki.php' => config_path('loki.php'),
            ], 'loki-config');
        }
    }
}
