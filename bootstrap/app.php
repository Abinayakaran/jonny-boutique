<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Illuminate\Support\Facades\Route::group([], base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [SecurityHeaders::class]);
        // Razorpay calls this server to server; it is authenticated by its HMAC signature instead.
        $middleware->validateCsrfTokens(except: ['webhooks/razorpay']);
        // Staff pages send guests to the admin login; shop pages (cart, checkout, account) to the shopper login.
        $middleware->redirectGuestsTo(fn ($request) => $request->is('admin', 'admin/*') ? route('login') : route('account.login'));
        $middleware->redirectUsersTo(fn ($request) => $request->is('admin', 'admin/*') ? '/admin' : route('account.show'));
        // Behind a load balancer / CDN in production, trust its forwarded headers so HTTPS + client IPs are correct.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : explode(',', $proxies));
        }
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
