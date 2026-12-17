<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'nothing-to-do'),

    /*
    |--------------------------------------------------------------------------
    | Application Version
    |--------------------------------------------------------------------------
    |
    | Format r.f.h_b (release, feature, hotfix, optional build). Shown quietly
    | at the bottom of the settings and logged in CHANGELOG.md. A fixed value
    | on purpose, not an env key: it describes the code, not the server. How it
    | is bumped: docs/VERSIONING.md.
    |
    */

    // Hub family run: the zone of a new account when the browser does not say one (App\Support\TimezoneDefaults).
    'default_user_timezone' => env('APP_DEFAULT_USER_TIMEZONE', 'Europe/Zurich'),

    'version' => '2.7.0_1',

    /*
    |--------------------------------------------------------------------------
    | Switched to the new app
    |--------------------------------------------------------------------------
    |
    | Off until the switch night (docs/RELEASE_RUNBOOK.md, D5): then "/", "/dashboard"
    | and the redirect after login lead everybody to the new board (/board) instead
    | of the old one (/app). Off, the code can ship before the switch without moving
    | users who are still on the old app. Set APP_SWITCHED=true in the .env to switch.
    |
    */

    'switched' => (bool) env('APP_SWITCHED', false),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => 'UTC',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    /*
     * Deliberately NOT read from the environment. The whole product is German
     * (UI copy, lang/de validation messages, every Carbon translatedFormat()
     * weekday/month name), and .env.example used to ship APP_LOCALE=en - a
     * production .env copied from it rendered "Monday, 21. September" on the
     * Tagesueberblick and would have shown Laravel's English validation
     * messages. A per-deployment switch for a language nothing else follows
     * only invites that mismatch.
     */
    'locale' => 'de',

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
