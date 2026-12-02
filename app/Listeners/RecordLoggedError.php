<?php

namespace App\Listeners;

use App\Services\Monitoring\ErrorMonitor;
use Illuminate\Log\Events\MessageLogged;
use Throwable;

/**
 * Bridges the normal Laravel log into the monitor, so warnings emitted by
 * existing services (payment gateways, Instagram API, storage) are visible in
 * the dashboard without rewriting those services.
 *
 * Exceptions logged with an `exception` object are skipped: the framework
 * reporter already stored them and recording again would double every 500.
 */
class RecordLoggedError
{
    /** @var array<int, string> */
    private const LEVELS = ['warning', 'error', 'critical', 'alert', 'emergency'];

    public function __construct(private readonly ErrorMonitor $monitor) {}

    public function handle(MessageLogged $event): void
    {
        if (! in_array(strtolower($event->level), self::LEVELS, true)) {
            return;
        }

        $context = $event->context;

        if (($context['monitor_ignore'] ?? false) === true) {
            return;
        }

        if (($context['exception'] ?? null) instanceof Throwable) {
            return;
        }

        try {
            $this->monitor->recordLog($event->level, $event->message, $context);
        } catch (Throwable) {
            // Logging must never be interrupted by the monitor.
        }
    }
}
