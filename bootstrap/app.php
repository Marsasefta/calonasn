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
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => \App\Http\Middleware\IsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $handleExpired = function (\Illuminate\Http\Request $request) {
            if ($request->hasSession()) {
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi halaman kedaluwarsa. Silakan coba lagi.',
                    'csrf_token' => csrf_token(),
                ], 419);
            }

            return redirect()
                ->back(fallback: url('/'))
                ->withInput($request->except(['password', 'password_confirmation', '_token']))
                ->with('error', 'Halaman sempat kedaluwarsa karena lama tidak aktif. Silakan coba kembali.');
        };

        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) use ($handleExpired) {
            return $handleExpired($request);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, \Illuminate\Http\Request $request) use ($handleExpired) {
            if ($e->getStatusCode() === 419) {
                return $handleExpired($request);
            }

            return null;
        });
    })
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'CheckUjianAccess' => \App\Http\Middleware\CheckUjianAccess::class,
    ]);
    })->create();
