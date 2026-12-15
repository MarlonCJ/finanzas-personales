<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\ApplyUserSettings::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Auto-recuperación: si el usuario borró la carpeta/archivo SQLite, redirigir al instalador sin error 500
        $exceptions->render(function (\Throwable $e, Request $request) {
            if (app()->runningUnitTests() || $request->expectsJson() || $request->is('instalar*')) {
                return null;
            }

            if (config('database.default') === 'sqlite') {
                $msg = $e->getMessage();
                if (str_contains($msg, 'does not exist') || str_contains($msg, 'no such table') || str_contains($msg, 'unable to open database')) {
                    @unlink(storage_path('app/installed.lock'));

                    return redirect()->route('installer.index');
                }
            }

            return null;
        });
    })->create();
