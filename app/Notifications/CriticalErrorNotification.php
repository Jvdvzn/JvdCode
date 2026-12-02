<?php

namespace App\Notifications;

use App\Models\ErrorEvent;
use Illuminate\Notifications\Notification;

/**
 * In-panel alert for a critical event. Delivered through Laravel's database
 * channel so the header bell and the unread counter are per administrator.
 */
class CriticalErrorNotification extends Notification
{
    public function __construct(public readonly ErrorEvent $event) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'error_id' => $this->event->getKey(),
            'public_id' => $this->event->public_id,
            'title' => 'خطای بحرانی در '.$this->event->moduleLabel(),
            'message' => $this->event->shortMessage(160),
            'severity' => $this->event->severity->value,
            'url' => route('admin.monitoring.errors.show', $this->event),
        ];
    }
}
