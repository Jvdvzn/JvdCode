<?php

namespace App\Services\Monitoring;

use App\Models\ErrorEvent;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Optional Telegram channel for critical alerts.
 *
 * The bot token and chat id come from the environment only — they are never
 * written to the database, the dashboard or a log line. A failure here is
 * deliberately silent: a monitoring notification must never become an error
 * source of its own.
 */
class TelegramErrorNotifier
{
    public function __construct(private readonly MonitorSettings $settings) {}

    public function ready(): bool
    {
        return $this->settings->telegramReady();
    }

    public function send(ErrorEvent $event): bool
    {
        if (! $this->ready()) {
            return false;
        }

        return $this->deliver($this->format($event));
    }

    /** Used by the "send test" button in the settings screen. */
    public function sendTest(): bool
    {
        if (! $this->ready()) {
            return false;
        }

        $text = "✅ <b>AK Optic error monitoring</b>\n"
            ."پیام آزمایشی — اتصال تلگرام درست کار می‌کند.\n"
            .'زمان: '.now()->format('Y-m-d H:i:s');

        return $this->deliver($text);
    }

    private function deliver(string $text): bool
    {
        try {
            $token = (string) config('error-monitor.telegram.token');

            $response = Http::asForm()
                ->timeout((int) config('error-monitor.telegram.timeout', 6))
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => (string) config('error-monitor.telegram.chat_id'),
                    'text' => Str::limit($text, 3900, '…'),
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => 'true',
                ]);

            return $response->successful();
        } catch (Throwable) {
            return false;
        }
    }

    private function format(ErrorEvent $event): string
    {
        $lines = [
            '🚨 <b>خطای بحرانی</b>',
            'ماژول: '.$this->escape($event->moduleLabel()),
            'پیام: '.$this->escape($event->shortMessage(300)),
        ];

        if ($event->location() !== '—') {
            $lines[] = 'محل: '.$this->escape($event->location());
        }

        if ($event->method !== null) {
            $lines[] = 'درخواست: '.$this->escape($event->method.' '.Str::limit((string) $event->url, 120));
        }

        $lines[] = 'زمان: '.$event->created_at?->format('Y-m-d H:i:s');
        $lines[] = 'شناسه: <code>'.substr((string) $event->public_id, 0, 8).'</code>';

        return implode("\n", array_filter($lines, fn (?string $line) => $line !== null));
    }

    private function escape(string $value): string
    {
        return htmlspecialchars(Str::limit($value, 500), ENT_QUOTES, 'UTF-8');
    }
}
