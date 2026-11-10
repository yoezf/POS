<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['plan' => \App\Http\Middleware\RequirePlan::class]);
        $middleware->appendToGroup('web', \App\Http\Middleware\EnsureSeatInPlan::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // 419: the page was open too long (or the session was replaced). Instead of the bare "Page Expired",
        // send people back to the form with what they typed (never the password) and a plain message.
        $exceptions->render(function (HttpException $e, $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }
            $message = 'Halaman sudah terlalu lama terbuka. Silakan coba lagi.';
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi sudah habis. Muat ulang halaman kasir lalu coba lagi.'], 419);
            }
            return redirect()->back()->withInput($request->except('password', 'password_confirmation', 'current_password', '_token'))
                ->withErrors(['username' => $message]);
        });
    })->create();
