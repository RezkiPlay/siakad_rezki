<?php

use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SessionTimeout;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

/*
|--------------------------------------------------------------------------
| Registrasi Middleware SIAKAD — Laravel 11 Style (bootstrap/app.php)
|--------------------------------------------------------------------------
| Jika masih pakai Laravel 10, daftarkan di:
| app/Http/Kernel.php → $routeMiddleware array
|
| Laravel 10 (Kernel.php):
|   protected $routeMiddleware = [
|       'role'    => \App\Http\Middleware\RoleMiddleware::class,
|       'active'  => \App\Http\Middleware\EnsureAccountActive::class,
|       'timeout' => \App\Http\Middleware\SessionTimeout::class,
|   ];
*/

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Tambahkan ke grup 'web' agar aktif di semua route web
        $middleware->web(append: [
            // Tidak dimasukkan ke grup web global — dipakai per-route
        ]);

        // Alias middleware untuk dipakai di route file
        $middleware->alias([
            'role'    => RoleMiddleware::class,
            'active'  => EnsureAccountActive::class,
            'timeout' => SessionTimeout::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Custom handling untuk 403 - redirect ke dashboard sendiri
        $exceptions->render(function (\Illuminate\Auth\Access\AuthorizationException $e) {
            return redirect()->back()->with('error', 'Akses ditolak.');
        });
    })
    ->create();
