<?php

use Oulaa\Settings\Repositories\SettingRepository;

if (! function_exists('setting')) {
    /**
     * Read a setting value from the database.
     *
     * Returns the stored value if it exists, otherwise the provided default.
     * Defaults are NOT pulled from Setting definitions — pass them explicitly.
     *
     *   setting('site_name')              // stored value or null
     *   setting('site_name', 'My App')    // stored value or 'My App'
     */
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SettingRepository::class)->get($key, $default);
    }
}
