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
        // ++ TAMBAHKAN INI ++
        $middleware->alias([
            'cek.peran' => \App\Http\Middleware\CekPeran::class,
        ]);
        // User nonaktif langsung dikeluarkan dari sesi
        $middleware->web(append: [
            \App\Http\Middleware\PastikanUserAktif::class,
        ]);
        // ++ BATAS TAMBAHAN ++
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
