<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [\App\Http\Middleware\LogoutSuspendedUser::class]);

        // Vercel (and the Docker nginx) terminate TLS in front of PHP; trust them so URLs and cookies use https
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'admin.access' => \App\Http\Middleware\AdminAccessControl::class,
        ]);
        
        // TIDAK menerapkan admin.access secara global
        // Middleware akan diterapkan secara spesifik di routes
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
