<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Class-based commands in app/Console/Commands (closures stay in routes/console.php).
    ->withCommands()
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn (Request $r) => $r->is(config('app.admin_path').'*', 'teach*') ? route('admin.login') : route('login'));
        $middleware->redirectUsersTo(fn (Request $r) => $r->user()?->isStaff() ? route('admin.dashboard') : ($r->user()?->homeUrl() ?? route('student.dashboard')));
        $middleware->alias([
            'staff' => \App\Http\Middleware\EnsureStaff::class,
            'perm' => \App\Http\Middleware\EnsurePermission::class,
            'student' => \App\Http\Middleware\EnsureActiveAccount::class,
        ]);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->web(append: [\App\Http\Middleware\SetLocale::class]);
        $middleware->encryptCookies(except: ['locale']);
        $middleware->validateCsrfTokens(except: ['payment/sslcommerz/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
