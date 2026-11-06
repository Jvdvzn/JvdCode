<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate for the admin panel. Any staff role passes; individual actions are
 * narrowed further by policies.
 */
class EnsureUserIsStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isAdmin()) {
            abort(403, 'دسترسی به پنل مدیریت مجاز نیست.');
        }

        return $next($request);
    }
}
