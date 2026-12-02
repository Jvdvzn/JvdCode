<?php

namespace App\Listeners;

use App\Enums\ErrorSeverity;
use App\Models\ErrorEvent;
use App\Services\Monitoring\ErrorMonitor;
use Illuminate\Auth\Events\Failed;
use Throwable;

/**
 * Failed sign-ins are a security signal even though they are not exceptions.
 * The submitted password never leaves the request: only the identifier and
 * guard are stored.
 */
class RecordFailedAuthentication
{
    public function __construct(private readonly ErrorMonitor $monitor) {}

    public function handle(Failed $event): void
    {
        try {
            $identifier = $event->credentials['identifier']
                ?? $event->credentials['email']
                ?? null;

            $this->monitor->recordMessage(
                message: 'Failed login attempt'.($identifier !== null ? " for {$identifier}" : ''),
                severity: ErrorSeverity::Warning,
                module: 'auth',
                context: array_filter([
                    'identifier' => $identifier,
                    'guard' => $event->guard,
                ], fn (mixed $value) => $value !== null),
                source: ErrorEvent::SOURCE_AUTH,
                exceptionClass: Failed::class,
            );
        } catch (Throwable) {
            // Authentication must proceed regardless of monitoring.
        }
    }
}
