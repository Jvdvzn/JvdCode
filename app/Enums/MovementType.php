<?php

namespace App\Enums;

/** Reasons a stock level can change. Sign is implied by the case. */
enum MovementType: string
{
    case Initial = 'initial';
    case Restock = 'restock';
    case Sale = 'sale';
    case SaleReversal = 'sale_reversal';
    case Adjustment = 'adjustment';
    case Return = 'return';
    case Damage = 'damage';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'Initial stock',
            self::Restock => 'Restock',
            self::Sale => 'Sale',
            self::SaleReversal => 'Sale reversal',
            self::Adjustment => 'Manual adjustment',
            self::Return => 'Customer return',
            self::Damage => 'Damaged / written off',
        };
    }

    /** Whether this movement increases on-hand stock. */
    public function isInbound(): bool
    {
        return in_array($this, [self::Initial, self::Restock, self::SaleReversal, self::Return], true);
    }
}
