<?php

namespace App\Enums;

/**
 * Normalised severity for every monitored event. Only Critical is allowed to
 * page an administrator; everything below stays in the dashboard.
 */
enum ErrorSeverity: string
{
    case Debug = 'debug';
    case Info = 'info';
    case Warning = 'warning';
    case Error = 'error';
    case Critical = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::Debug => 'عیبیابی',
            self::Info => 'اطلاع',
            self::Warning => 'هشدار',
            self::Error => 'خطا',
            self::Critical => 'بحرانی',
        };
    }

    /** Tailwind classes for the small status pill used across the panel. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Debug, self::Info => 'border-info/30 bg-info-wash text-info',
            self::Warning => 'border-warning/30 bg-warning-wash text-warning',
            self::Error => 'border-danger/30 bg-danger-wash text-danger',
            self::Critical => 'border-danger bg-danger text-ivory',
        };
    }

    /** Highest to lowest, for sorting and "at least this severe" filters. */
    public function rank(): int
    {
        return match ($this) {
            self::Debug => 10,
            self::Info => 20,
            self::Warning => 30,
            self::Error => 40,
            self::Critical => 50,
        };
    }

    public function notifies(): bool
    {
        return $this === self::Critical;
    }

    /** Map a Monolog / Laravel log level onto the monitor scale. */
    public static function fromLogLevel(string $level): self
    {
        return match (strtolower($level)) {
            'debug' => self::Debug,
            'info' => self::Info,
            'notice' => self::Info,
            'warning' => self::Warning,
            'error' => self::Error,
            'critical', 'alert', 'emergency' => self::Critical,
            default => self::Error,
        };
    }

    /** Map an HTTP failure status onto the monitor scale. */
    public static function fromHttpStatus(int $status): self
    {
        return match (true) {
            $status === 422 => self::Info,
            $status === 429 => self::Warning,
            $status >= 500 => self::Critical,
            $status === 401, $status === 403, $status === 419 => self::Warning,
            default => self::Warning,
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
