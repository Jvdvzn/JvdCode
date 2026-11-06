<?php

namespace App\Enums;

enum Gender: string
{
    case Unisex = 'unisex';
    case Men = 'men';
    case Women = 'women';

    public function label(): string
    {
        return match ($this) {
            self::Unisex => 'Unisex',
            self::Men => 'Men',
            self::Women => 'Women',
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
