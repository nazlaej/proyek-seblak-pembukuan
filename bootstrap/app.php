<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureBookkeepingRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'active' => EnsureActiveUser::class,
            'bookkeeping.role' => EnsureBookkeepingRole::class,
        ]);
        $middleware->redirectGuestsTo(fn (Request $request): string => route('pembukuan.login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->is('dashboard/*') || $request->expectsJson(),
        );
    })->create();
