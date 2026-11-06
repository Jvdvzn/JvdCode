<?php

namespace App\Enums;

/**
 * Lifecycle of an order. Transitions are validated by
 * App\Services\OrderStateMachine — arbitrary jumps are rejected.
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case OnHold = 'on_hold';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending payment',
            self::Paid => 'Paid',
            self::Processing => 'Processing',
            self::Shipped => 'Shipped',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
            self::Refunded => 'Refunded',
            self::OnHold => 'On hold',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Paid, self::Processing => 'info',
            self::Shipped, self::Delivered => 'success',
            self::Cancelled, self::Refunded => 'danger',
            self::OnHold => 'neutral',
        };
    }

    /** @return array<string> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [
                self::Paid->value,
                self::Processing->value,
                self::OnHold->value,
                self::Cancelled->value,
            ],
            self::Paid => [
                self::Processing->value,
                self::Shipped->value,
                self::OnHold->value,
                self::Cancelled->value,
            ],
            self::Processing => [
                self::Shipped->value,
                self::OnHold->value,
                self::Cancelled->value,
            ],
            self::OnHold => [
                self::Processing->value,
                self::Paid->value,
                self::Cancelled->value,
            ],
            self::Shipped => [self::Delivered->value, self::Refunded->value],
            self::Delivered => [self::Refunded->value],
            self::Cancelled, self::Refunded => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target->value, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    public function isFulfilable(): bool
    {
        return in_array($this, [self::Paid, self::Processing, self::OnHold], true);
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
