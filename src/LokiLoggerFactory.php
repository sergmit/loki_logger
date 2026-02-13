<?php

declare(strict_types=1);

namespace BureauPartners\LaravelLoki;

use Monolog\Handler\WhatFailureGroupHandler;
use Monolog\Level;
use Monolog\Logger;

class LokiLoggerFactory
{
    public function __invoke(array $config): Logger
    {
        $level = Logger::toMonologLevel($config['level'] ?? 'debug');

        $handler = new LokiHandler(
            url: $config['url'] ?? config('loki.url', 'http://localhost:3100'),
            labels: $this->resolveLabels($config),
            auth: $this->resolveAuth($config),
            level: $level instanceof Level ? $level : Level::Debug,
            bubble: $config['bubble'] ?? true,
            batchSize: (int) ($config['batch_size'] ?? config('loki.batch_size', 10)),
            timeout: (float) ($config['timeout'] ?? config('loki.timeout', 5)),
            connectTimeout: (float) ($config['connect_timeout'] ?? config('loki.connect_timeout', 2)),
        );

        // WhatFailureGroupHandler: if Loki is down, your app won't crash
        $safeHandler = new WhatFailureGroupHandler([$handler]);

        return new Logger('loki', [$safeHandler]);
    }

    protected function resolveLabels(array $config): array
    {
        $defaults = [
            'app' => config('app.name', 'laravel'),
            'environment' => config('app.env', 'production'),
            'server' => config('loki.server', gethostname()),
        ];

        $configLabels = $config['labels'] ?? config('loki.labels', []);

        return array_merge($defaults, $configLabels);
    }

    protected function resolveAuth(array $config): ?array
    {
        $user = $config['auth_user'] ?? config('loki.auth.user', '');
        $password = $config['auth_password'] ?? config('loki.auth.password', '');

        if (empty($user) && empty($password)) {
            return null;
        }

        return [$user, $password];
    }
}
