<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Strict security headers, including a nonce-based Content-Security-Policy.
 * Alpine uses its CSP build, so no 'unsafe-eval' or 'unsafe-inline' scripts are needed.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $dev = app()->environment('local') && Vite::isRunningHot();
        $viteOrigin = $dev ? ' '.$this->viteOrigin() : '';
        $viteWs = $dev ? ' '.str_replace('http', 'ws', $this->viteOrigin()) : '';

        // Only the payment page may load Razorpay Checkout (its script, iframe and API calls).
        $rzp = $request->routeIs('checkout.pay');
        $rzpScript = $rzp ? ' https://checkout.razorpay.com' : '';
        $rzpConnect = $rzp ? ' https://api.razorpay.com https://lumberjack.razorpay.com' : '';

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' 'strict-dynamic'{$rzpScript}{$viteOrigin}",
            "style-src 'self' 'unsafe-inline'{$viteOrigin}",
            $rzp ? "img-src 'self' data: blob: https://*.razorpay.com" : "img-src 'self' data: blob:",
            "font-src 'self' data:",
            "connect-src 'self'{$rzpConnect}{$viteOrigin}{$viteWs}",
            $rzp ? 'frame-src https://api.razorpay.com https://checkout.razorpay.com' : '',
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
            app()->environment('production') ? 'upgrade-insecure-requests' : '',
        ]);

        $headers = [
            'Content-Security-Policy' => preg_replace('/(; )+/', '; ', trim($csp, '; ')),
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];



        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        // The admin area (including Fortify's sign-in pages) is never indexed or cached — override defaults.
        if ($request->is('admin', 'admin/*')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        $response->headers->remove('X-Powered-By');

        return $response;
    }

    private function viteOrigin(): string
    {
        $hot = @file_get_contents(public_path('hot'));

        return $hot ? rtrim(trim($hot), '/') : 'http://localhost:5173';
    }
}
