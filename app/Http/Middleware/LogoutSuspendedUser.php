<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * LoginRequest only blocks suspended users at login; this ends sessions that were open when the admin suspended them.
 */
class LogoutSuspendedUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->status === 'suspended') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort_if($request->expectsJson(), 403, 'Your account has been suspended.');

            return redirect()->route('login')->withErrors([
                'email' => 'Your account has been suspended. Please contact administrator for more information.',
            ]);
        }

        return $next($request);
    }
}
