<?php

use Illuminate\Support\Facades\Route;
use Invoitrade\OtelCommon\OtelLogger;

Route::get('/', function (OtelLogger $logger) {
    // Automatic dependency injection
    $logger->info('Home page accessed', [
        'ip' => request()->ip(),
        'user_agent' => request()->userAgent(),
    ]);

    return view('welcome');
});

Route::post('/api/users', function (OtelLogger $logger) {
    $logger->info('User creation requested', [
        'data' => request()->all(),
    ]);

    // Your business logic...

    $logger->info('User created successfully', [
        'user_id' => 123,
    ]);

    return response()->json(['id' => 123]);
});

Route::get('/error-example', function (OtelLogger $logger) {
    try {
        throw new \Exception('Test error');
    } catch (\Throwable $e) {
        $logger->logException($e);
        return response()->json(['error' => $e->getMessage()], 500);
    }
});
