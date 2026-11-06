<?php

namespace App\Enums;

/**
 * Roles available on the platform. Authorisation is driven by these values
 * through policies — see App\Policies.
 */
enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case ProductManager = 'product_manager';
    case OrderManager = 'order_manager';
    case ContentEditor = 'content_editor';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super administrator',
            self::Admin => 'Store administrator',
            self::ProductManager => 'Product manager',
            self::OrderManager => 'Order manager',
            self::ContentEditor => 'Content editor',
            self::Customer => 'Customer',
        };
    }

    public function isStaff(): bool
    {
        return $this !== self::Customer;
    }

    /**
     * Roles that may never be granted by anyone other than a super administrator.
     * Guards against a store administrator escalating their own account.
     */
    public function isPrivileged(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Admin], true);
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
