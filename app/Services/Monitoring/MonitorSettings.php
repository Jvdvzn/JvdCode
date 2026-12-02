<?php

namespace App\Services\Monitoring;

use App\Models\StoreSetting;

/**
 * Administrator-editable monitor switches. Values are stored in the existing
 * store_settings table (one cached query per request) and fall back to
 * config/error-monitor.php, which in turn falls back to .env.
 *
 * Telegram credentials are NOT stored here: they are secrets and live in the
 * environment. The panel can only enable/disable and test them.
 */
class MonitorSettings
{
    public const ENABLED = 'error_monitor.enabled';

    public const RETENTION_DAYS = 'error_monitor.retention_days';

    public const MASK_IPS = 'error_monitor.mask_ips';

    public const CAPTURE_HTTP = 'error_monitor.capture_http';

    public const FRONTEND = 'error_monitor.frontend';

    public const NOTIFY_CRITICAL = 'error_monitor.notify_critical';

    public const THROTTLE_MINUTES = 'error_monitor.throttle_minutes';

    public const TELEGRAM_ENABLED = 'error_monitor.telegram_enabled';

    public function enabled(): bool
    {
        return (bool) StoreSetting::get(self::ENABLED, config('error-monitor.enabled', true));
    }

    public function retentionDays(): int
    {
        $days = (int) StoreSetting::get(self::RETENTION_DAYS, config('error-monitor.retention_days', 30));

        return max(1, min(365, $days));
    }

    public function maskIps(): bool
    {
        return (bool) StoreSetting::get(self::MASK_IPS, config('error-monitor.mask_ips', false));
    }

    public function captureHttp(): bool
    {
        return (bool) StoreSetting::get(self::CAPTURE_HTTP, config('error-monitor.http.capture', true));
    }

    public function frontendEnabled(): bool
    {
        return (bool) StoreSetting::get(self::FRONTEND, config('error-monitor.frontend.enabled', true));
    }

    public function notifyCritical(): bool
    {
        return (bool) StoreSetting::get(self::NOTIFY_CRITICAL, config('error-monitor.notifications.critical', true));
    }

    public function throttleMinutes(): int
    {
        $minutes = (int) StoreSetting::get(
            self::THROTTLE_MINUTES,
            config('error-monitor.notifications.throttle_minutes', 15),
        );

        return max(1, min(1440, $minutes));
    }

    public function telegramEnabled(): bool
    {
        return (bool) StoreSetting::get(
            self::TELEGRAM_ENABLED,
            config('error-monitor.telegram.enabled', false),
        );
    }

    /** True only when the switch is on AND both credentials are present. */
    public function telegramReady(): bool
    {
        return $this->telegramEnabled()
            && filled(config('error-monitor.telegram.token'))
            && filled(config('error-monitor.telegram.chat_id'));
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return [
            'enabled' => $this->enabled(),
            'retention_days' => $this->retentionDays(),
            'mask_ips' => $this->maskIps(),
            'capture_http' => $this->captureHttp(),
            'frontend' => $this->frontendEnabled(),
            'notify_critical' => $this->notifyCritical(),
            'throttle_minutes' => $this->throttleMinutes(),
            'telegram_enabled' => $this->telegramEnabled(),
        ];
    }

    /**
     * @param  array{enabled?: bool, retention_days?: int, mask_ips?: bool, capture_http?: bool, frontend?: bool, notify_critical?: bool, throttle_minutes?: int, telegram_enabled?: bool}  $values
     */
    public function update(array $values): void
    {
        $booleans = [
            'enabled' => self::ENABLED,
            'mask_ips' => self::MASK_IPS,
            'capture_http' => self::CAPTURE_HTTP,
            'frontend' => self::FRONTEND,
            'notify_critical' => self::NOTIFY_CRITICAL,
            'telegram_enabled' => self::TELEGRAM_ENABLED,
        ];

        foreach ($booleans as $input => $key) {
            StoreSetting::set($key, (bool) ($values[$input] ?? false) ? '1' : '0', 'boolean');
        }

        if (array_key_exists('retention_days', $values)) {
            StoreSetting::set(self::RETENTION_DAYS, max(1, min(365, (int) $values['retention_days'])), 'integer');
        }

        if (array_key_exists('throttle_minutes', $values)) {
            StoreSetting::set(
                self::THROTTLE_MINUTES,
                max(1, min(1440, (int) $values['throttle_minutes'])),
                'integer',
            );
        }
    }
}
