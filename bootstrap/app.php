<?php

use App\Http\Middleware\EnsureActiveEmployee;
use App\Http\Middleware\EnsureAdminOnly;
use App\Http\Middleware\EnsureEmployeePortalAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        __DIR__.'/../app/Console/Commands',
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'employee.portal' => EnsureEmployeePortalAccess::class,
            'employee.active' => EnsureActiveEmployee::class,
            'admin.only' => EnsureAdminOnly::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Use Laravel's default exception handling.
    })
    ->create();
