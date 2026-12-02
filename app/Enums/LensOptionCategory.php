<?php

namespace App\Enums;

/**
 * The three independent groups of a lens configuration. Materials and
 * coatings are offered alongside every lens type, so they live in one table
 * instead of three near-identical ones.
 */
enum LensOptionCategory: string
{
    case Type = 'type';
    case Material = 'material';
    case Coating = 'coating';

    public function label(): string
    {
        return match ($this) {
            self::Type => 'نوع عدسی',
            self::Material => 'جنس عدسی',
            self::Coating => 'پوشش اضافی',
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
