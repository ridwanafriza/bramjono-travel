<?php

use App\Http\Middleware\EnsureUserHasRole;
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
        // alias middleware role -> dipakai: Route::middleware('role:superadmin')
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        // user sudah login tapi buka /login atau /register -> kembalikan ke halamannya
        $middleware->redirectUsersTo(function ($request) {
            $user = $request->user();

            return match ($user?->role) {
                'superadmin' => '/superadmin',
                'administrator', 'admin' => '/administrator/profile',
                default => '/index.html',
            };
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
