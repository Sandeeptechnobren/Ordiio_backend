<?php
use Illuminate\Support\Facades\ServiceProvider;
use Illuminate\Support\Facades\Facade;


// return [
//     'name' => env('APP_NAME', 'Laravel'),
//     'env' => env('APP_ENV', 'production'),
//     'debug' => (bool) env('APP_DEBUG', false),
//     'url' => env('APP_URL', 'http://localhost'),
//     'timezone' => 'UTC',
//     'locale' => env('APP_LOCALE', 'en'),
//     'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),
//     'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),
//     'cipher' => 'AES-256-CBC',
//     'key' => env('APP_KEY'),
//     'previous_keys' => [
//         ...array_filter(
//             explode(',', env('APP_PREVIOUS_KEYS', ''))
//         ),
//     ],
//     // 'providers' => [
//     //     Maatwebsite\Excel\ExcelServiceProvider::class,
//     // ];
// ];

return [
    'name' => env('APP_NAME', 'Laravel'),
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost'),
    'timezone' => 'UTC',
    'locale' => 'en',
    'fallback_locale' => 'en',
    'faker_locale' => 'en_US',
    'key' => env('APP_KEY'),
    'cipher' => 'AES-256-CBC',

    // 'providers' => [
    //     /*
    //      * Laravel Framework Service Providers...
    //      */
    //     Illuminate\Auth\AuthServiceProvider::class,
    //     Illuminate\Cache\CacheServiceProvider::class,
    //     Illuminate\Foundation\Providers\ConsoleSupportServiceProvider::class,
    //     Illuminate\Cookie\CookieServiceProvider::class,
    //     Illuminate\Database\DatabaseServiceProvider::class,
    //     Illuminate\Encryption\EncryptionServiceProvider::class,
    //     Illuminate\Filesystem\FilesystemServiceProvider::class,
    //     Illuminate\Foundation\Providers\FoundationServiceProvider::class,
    //     Illuminate\Hashing\HashServiceProvider::class,
    //     Illuminate\Pagination\PaginationServiceProvider::class,
    //     Illuminate\Pipeline\PipelineServiceProvider::class,
    //     Illuminate\Queue\QueueServiceProvider::class,
    //     Illuminate\Session\SessionServiceProvider::class,
    //     Illuminate\View\ViewServiceProvider::class, // This fixes the blade.compiler error

    //     /*
    //      * Package Service Providers...
    //      */
    //     WorkOS\Laravel\WorkOSServiceProvider::class,

    //     /*
    //      * Application Service Providers...
    //      */
    //     App\Providers\AppServiceProvider::class,
    // ],
    'providers' => [ 
        /*
         * Laravel Framework Service Providers...
         */
        Illuminate\Auth\AuthServiceProvider::class,
        Illuminate\Cache\CacheServiceProvider::class,
        Illuminate\Foundation\Providers\ConsoleSupportServiceProvider::class,
        Illuminate\Cookie\CookieServiceProvider::class,
        Illuminate\Database\DatabaseServiceProvider::class,
        Illuminate\Encryption\EncryptionServiceProvider::class,
        Illuminate\Filesystem\FilesystemServiceProvider::class,
        Illuminate\Foundation\Providers\FoundationServiceProvider::class,
        Illuminate\Hashing\HashServiceProvider::class,
        Illuminate\Pagination\PaginationServiceProvider::class,
        Illuminate\Pipeline\PipelineServiceProvider::class,
        Illuminate\Queue\QueueServiceProvider::class,
        Illuminate\Session\SessionServiceProvider::class,
        Illuminate\Translation\TranslationServiceProvider::class, // Added for Validation
        Illuminate\Validation\ValidationServiceProvider::class,   // Fixed: Added for Validator
        Illuminate\View\ViewServiceProvider::class,

        /*
         * Package Service Providers...
         */
        // WorkOS\Laravel\WorkOSServiceProvider::class,

        /*
         * Application Service Providers...
         */
        App\Providers\AppServiceProvider::class,
    ],
    'aliases' => [
        'App' => Illuminate\Support\Facades\App::class,
        'Artisan' => Illuminate\Support\Facades\Artisan::class,
        'Auth' => Illuminate\Support\Facades\Auth::class,
        'Config' => Illuminate\Support\Facades\Config::class,
        'DB' => Illuminate\Support\Facades\DB::class,
        'Http' => Illuminate\Support\Facades\Http::class,
        'Log' => Illuminate\Support\Facades\Log::class,
        'Route' => Illuminate\Support\Facades\Route::class,
        'Session' => Illuminate\Support\Facades\Session::class,
        'Storage' => Illuminate\Support\Facades\Storage::class,
        // 'WorkOS' => WorkOS\Laravel\Facades\WorkOS::class,
    ],
];