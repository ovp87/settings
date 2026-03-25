<?php

declare(strict_types=1);

namespace Oulaa\Settings\Providers;

use Illuminate\Support\ServiceProvider;
use Oulaa\Settings\Repositories\SettingRepository;
use Oulaa\Settings\SettingsService;

class SettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/oulaa.php', 'oulaa');

        $this->app->singleton(SettingRepository::class);
        $this->app->singleton(SettingsService::class);
    }

    public function boot(): void
    {
        // Flush the in-memory setting cache between Octane requests so each
        // request sees the latest persisted values.
        if (class_exists(\Laravel\Octane\Events\RequestTerminated::class)) {
            $this->app['events']->listen(
                \Laravel\Octane\Events\RequestTerminated::class,
                fn () => app(SettingRepository::class)->flush()
            );
        }

        $this->publishes([
            __DIR__ . '/../../config/oulaa.php' => config_path('oulaa.php'),
        ], 'oulaa-settings-config');

        $this->publishes([
            __DIR__ . '/../../resources/js' => resource_path('js/vendor/oulaa/settings'),
        ], 'oulaa-settings-vue-components');

        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        $this->publishes([
            __DIR__ . '/../../database/migrations' => database_path('migrations'),
        ], 'oulaa-settings-migrations');
    }
}
