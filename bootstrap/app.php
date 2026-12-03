<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        channels: __DIR__ . '/../routes/channels.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware) {
        $trustedProxies = env('TRUSTED_PROXIES');
        $middleware->trustProxies(at: filled($trustedProxies) ? array_map('trim', explode(',', (string) $trustedProxies)) : '*');
        $middleware->validateCsrfTokens(except: [
            'mobile/login',
            'mobile/register-fcm',
        ]);
        $middleware->alias([
            'jabatan.aktif' => \App\Http\Middleware\BlockNonAktifJabatan::class,
            'superadmin' => \App\Http\Middleware\EnsureSuperAdmin::class,
            'admin' => \App\Http\Middleware\EnsureAdminOrSuperAdmin::class,
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\TrackUserActivityMiddleware::class,
        ]);
    })

    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi Anda telah berakhir. Silakan muat ulang halaman atau login kembali.',
                ], 419);
            }

            return redirect()
                ->route('login')
                ->with('warning', 'Sesi login telah diperbarui secara otomatis. Silakan masukkan NIK dan Password Anda.');
        });
    })->create();
