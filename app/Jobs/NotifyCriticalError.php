<?php

namespace App\Jobs;

use App\Enums\UserRole;
use App\Models\ErrorEvent;
use App\Models\User;
use App\Notifications\CriticalErrorNotification;
use App\Services\Monitoring\TelegramErrorNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Fan-out for a critical error: database notifications for every active
 * administrator, plus Telegram when it is configured. Queued so the visitor
 * who triggered the error never waits for the alerting.
 */
class NotifyCriticalError implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 60];

    public function __construct(public readonly int $errorEventId) {}

    public function handle(TelegramErrorNotifier $telegram): void
    {
        $event = ErrorEvent::query()->find($this->errorEventId);

        if ($event === null) {
            return;
        }

        $admins = User::query()
            ->whereIn('role', [UserRole::SuperAdmin->value, UserRole::Admin->value])
            ->where('is_active', true)
            ->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new CriticalErrorNotification($event));
        }

        $telegram->send($event);
    }

    /** Alerting failures are never re-thrown into the application. */
    public function failed(?Throwable $exception): void
    {
        // Intentionally empty: the event itself is already stored and visible.
    }
}
