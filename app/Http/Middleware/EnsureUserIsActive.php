<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks deactivated accounts after authentication.
 *
 * A customer disabled from the admin panel keeps a valid session cookie;
 * this stops that session from reaching account or checkout pages.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'حساب کاربری شما غیرفعال شده است.'], 403);
            }

            return redirect()->route('login')
                ->withErrors(['email' => 'حساب کاربری شما غیرفعال شده است.']);
        }

        return $next($request);
    }
}
