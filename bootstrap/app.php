<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use Modules\Auth\Http\Middleware\CheckRole;
use App\Http\Controllers\PayUController;

return Application::configure(basePath: dirname(__DIR__))

    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',

        // UNCOMMENT AND USE THIS BLOCK FOR EXTERNAL CALLBACKS
        then: function () {
            Route::post('/payu/response', [PayUController::class, 'handleResponse'])
                ->name('payu.response');
            // No need to use ->withoutMiddleware() here because 
            // this block doesn't use the 'web' middleware group by default.
        },
    )

    ->withMiddleware(function (Middleware $middleware): void {

        // Register role middleware
        $middleware->alias([
            'role' => CheckRole::class,
        ]);

        // Optional: If you still get a 419 error, keep this.
        // It ensures that even if the route is hit through the web group, CSRF is ignored.
        $middleware->validateCsrfTokens(except: [
            'payu/response',
            'webhooks/*', 
        ]);

    })

    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->reportable(function (\Throwable $e) {
            \Modules\Crm\Services\ErrorMonitoringService::recordException($e);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();