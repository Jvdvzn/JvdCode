<?php

namespace App\Enums;

enum ErrorStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
    case Ignored = 'ignored';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'باز',
            self::Resolved => 'حل‌شده',
            self::Ignored => 'نادیده‌گرفته',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Open => 'border-danger/30 bg-danger-wash text-danger',
            self::Resolved => 'border-success/30 bg-success-wash text-success',
            self::Ignored => 'border-line bg-ivory-deep text-muted',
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
