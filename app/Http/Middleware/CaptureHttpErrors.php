<?php

namespace App\Http\Middleware;

use App\Services\Monitoring\ErrorMonitor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Catches error responses that are returned without an exception — manual
 * abort-like responses, JSON failures from controllers, maintenance replies.
 *
 * Exceptions never reach this middleware (the kernel renders them above the
 * stack), so they are recorded by the exception reporter instead. The guard
 * flags prevent a request from producing two rows.
 */
class CaptureHttpErrors
{
    public function __construct(private readonly ErrorMonitor $monitor) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->monitor->startRequest();

        $response = $next($request);

        try {
            if ($response->getStatusCode() >= 400) {
                $this->monitor->recordHttp($response->getStatusCode(), $request);
            }
        } catch (Throwable) {
            // Monitoring must never replace a working response.
        }

        return $response;
    }
}
