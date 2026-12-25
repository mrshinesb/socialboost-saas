<?php

use App\Http\Middleware\ApplyRegion;
use App\Http\Middleware\EnsureActiveUser;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn ($request) => route($request->is('admin/*') ? 'admin.login' : 'login'));
        $middleware->redirectUsersTo(fn ($request) => route($request->user()->isAdmin() ? 'admin.dashboard' : 'dashboard'));
        $middleware->web(append: [ApplyRegion::class]);
        $middleware->validateCsrfTokens(except: ['webhooks/stripe', 'webhooks/paypal']);
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'active' => EnsureActiveUser::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $exception) => $request->is('api/*') || $request->expectsJson());
    })->create();
