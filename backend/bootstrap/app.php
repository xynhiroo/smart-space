<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->trustProxies(
            at: env('TRUSTED_PROXIES') ? array_map('trim', explode(',', (string) env('TRUSTED_PROXIES'))) : null,
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );

        $middleware->alias([
            'prevent-back-history' => \App\Http\Middleware\PreventBackHistory::class,
        ]);

            // Auth redirects per area: admin.* dan mahasiswa.*
        $middleware->redirectGuestsTo(function (Request $request): ?string {
            if ($request->routeIs('admin.*') || $request->is('admin', 'admin/*')) {
                return route('admin.login');
            }

            if ($request->routeIs('mahasiswa.*') || $request->is('ruangan', 'ruangan/*')) {
                return route('mahasiswa.login');
            }

            return null;
        });

        $middleware->redirectUsersTo(function (Request $request): ?string {
            if ($request->routeIs('admin.*') || $request->is('admin', 'admin/*')) {
                return Auth::guard('admin')->check() ? route('admin.dashboard') : null;
            }

            return Auth::guard('mahasiswa')->check() ? route('mahasiswa.home') : null;
        });
        })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
