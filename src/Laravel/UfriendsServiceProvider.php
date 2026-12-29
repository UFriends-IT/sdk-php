<?php

declare(strict_types=1);

namespace Ufriends\Sdk\Laravel;

use Ufriends\Sdk\UfriendsClient;

if (class_exists(\Illuminate\Support\ServiceProvider::class)) {
    class UfriendsServiceProvider extends \Illuminate\Support\ServiceProvider
    {
        public function register(): void
        {
            $this->mergeConfigFrom(__DIR__ . '/../../config/ufriends.php', 'ufriends');

            $this->app->singleton(UfriendsClient::class, function ($app) {
                $config = $app['config']->get('ufriends', []);
                return new UfriendsClient(
                    apiKey: (string) ($config['api_key'] ?? ''),
                    baseUrl: (string) ($config['base_url'] ?? UfriendsClient::DEFAULT_BASE_URL),
                    timeoutSeconds: (int) ($config['timeout'] ?? 30),
                    maxRetries: (int) ($config['max_retries'] ?? 2),
                );
            });

            $this->app->alias(UfriendsClient::class, 'ufriends');
        }

        public function boot(): void
        {
            if ($this->app->runningInConsole()) {
                $this->publishes([
                    __DIR__ . '/../../config/ufriends.php' => config_path('ufriends.php'),
                ], 'ufriends-config');
            }
        }
    }
}
