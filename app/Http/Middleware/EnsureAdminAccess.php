<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate for every /admin page after login:
 *  - deactivated accounts are signed out immediately (even mid-session);
 *  - when two-factor is required, staff must finish authenticator setup before anything else.
 */
class EnsureAdminAccess
{
    private const SETUP_ROUTES = ['admin.security'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Your account is not active. Please contact the store owner.']);
        }

        if (config('admin.require_two_factor') && ! $user->hasTwoFactorEnabled() && ! $request->routeIs(...self::SETUP_ROUTES)) {
            return redirect()->route('admin.security')
                ->with('warning', 'For security, please set up two-factor authentication before continuing.');
        }

        // Admin pages must never be cached by browsers or proxies, or indexed.
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
