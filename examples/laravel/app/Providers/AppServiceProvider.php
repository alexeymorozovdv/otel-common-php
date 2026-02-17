<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Invoitrade\OtelCommon\OtelLogger;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // OtelServiceProvider is already registered in config/app.php
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Example: Use OtelLogger in application
        $logger = $this->app->make(OtelLogger::class);

        // Log application boot
        $logger->info('Application booted', [
            'app_name' => config('app.name'),
            'environment' => config('app.env'),
        ]);
    }
}
