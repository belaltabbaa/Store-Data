<?php

use App\Http\Middleware\CheckUserRole;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\LocalCsrfProtection;
use App\Http\Middleware\NoBackHistory;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(replace: [
            ValidateCsrfToken::class => LocalCsrfProtection::class,
        ]);
        $middleware->alias(['IsAdmin' => CheckUserRole::class, 'NoBackHistory' => NoBackHistory::class, 'active' => EnsureAccountIsActive::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
