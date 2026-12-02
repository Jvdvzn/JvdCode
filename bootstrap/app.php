<?php

use App\Http\Middleware\CaptureHttpErrors;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserIsStaff;
use App\Services\Monitoring\ErrorMonitor;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'staff' => EnsureUserIsStaff::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('account.profile'));

        // Records error responses that never throw (manual 503s, JSON error
        // payloads). Exceptions are handled by the reporter below.
        $middleware->append(CaptureHttpErrors::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Every reported exception — PHP, Laravel, database, HTTP client — is
        // stored once. Monitoring failures are swallowed inside the service.
        $exceptions->report(function (Throwable $exception): void {
            try {
                app(ErrorMonitor::class)->recordException($exception);
            } catch (Throwable) {
                // Never let monitoring break exception reporting.
            }
        });

        // Exceptions that the framework does not report (404, 403, 419, 422, 429)
        // still matter to the dashboard; capture their status here without
        // replacing the framework's own rendering (returning null falls through).
        $exceptions->render(function (Throwable $exception, Request $request): ?Response {
            try {
                $monitor = app(ErrorMonitor::class);

                if ($monitor->ignores($request)) {
                    return null;
                }

                if ($exception instanceof ValidationException) {
                    if ($request->expectsJson()) {
                        $monitor->recordHttp(422, $request);
                    }

                    return null;
                }

                if ($exception instanceof HttpExceptionInterface) {
                    $monitor->recordHttp($exception->getStatusCode(), $request);
                }
            } catch (Throwable) {
                // Rendering must never depend on the monitor.
            }

            return null;
        });
    })->create();
