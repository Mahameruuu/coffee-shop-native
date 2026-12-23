<?php

use App\Http\Middleware\EnsureRole;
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
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);

        // Pengguna yang sudah login dan membuka /login diarahkan ke dashboard.
        $middleware->redirectUsersTo('/');

        // Tamu yang membuka halaman pelanggan diarahkan ke Login Pelanggan,
        // selain itu (halaman owner/kasir) ke Login Owner & Kasir.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('/', 'pesan', 'keranjang*', 'pesanan*', 'profil')
            ? route('login')
            : route('admin.login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
