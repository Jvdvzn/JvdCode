<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\AdminActivityLog;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Single choke point for order status changes.
 *
 * Every transition is validated against the graph in OrderStatus, recorded in
 * order_status_histories, and applied with its side effects (timestamps,
 * stock restoration) in one transaction. Controllers never assign status
 * directly.
 */
class OrderStateMachine
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly CouponService $coupons,
    ) {}

    /**
     * Move an order to a new status.
     *
     * @throws InvalidArgumentException when the transition is not allowed
     */
    public function transition(
        Order $order,
        OrderStatus $to,
        ?string $note = null,
        ?int $actorId = null,
        array $context = [],
    ): Order {
        $from = $order->status;

        if ($from === $to) {
            return $order; // idempotent — no-op, not an error
        }

        if (! $from->canTransitionTo($to)) {
            throw new InvalidArgumentException(sprintf(
                'Order %s cannot move from [%s] to [%s].',
                $order->number,
                $from->value,
                $to->value,
            ));
        }

        return DB::transaction(function () use ($order, $from, $to, $note, $actorId, $context) {
            // Stock was decremented for every order at checkout — including
            // pending ones — so any move into Cancelled/Refunded must hand the
            // units back. Reaching these states is only possible from a state
            // that held stock (canTransitionTo blocks Cancelled → anything),
            // so no extra condition is needed and repeats stay impossible.
            $restocking = in_array($to, [OrderStatus::Cancelled, OrderStatus::Refunded], true);

            $order->status = $to;
            $this->applySideEffects($order, $to);

            $order->save();

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'note' => $note,
                'user_id' => $actorId,
            ]);

            if ($restocking) {
                $this->inventory->restoreOrderItems($order->items()->get(), $actorId);
                $this->coupons->release($order->coupon_id, $order->id);
            }

            AdminActivityLog::record(
                "order.status.{$to->value}",
                $order,
                array_merge(['from' => $from->value, 'to' => $to->value, 'note' => $note], $context),
                $actorId,
            );

            return $order->refresh();
        });
    }

    /** Timestamps that belong to each terminal-ish status. */
    private function applySideEffects(Order $order, OrderStatus $to): void
    {
        match ($to) {
            OrderStatus::Paid => $order->paid_at ??= now(),
            OrderStatus::Shipped => $order->shipped_at ??= now(),
            OrderStatus::Delivered => $order->delivered_at ??= now(),
            OrderStatus::Cancelled => $order->cancelled_at ??= now(),
            default => null,
        };

        if ($to === OrderStatus::Cancelled && $order->isPaid()) {
            // Money already moved. payment_status stays Paid on purpose: a
            // refund is a separate, explicit admin action, never implied by
            // cancellation alone.
        }
    }

    /**
     * Statuses an admin may pick from the order screen.
     *
     * @return array<string, string> value => label
     */
    public function availableTargets(Order $order): array
    {
        $targets = [];

        foreach ($order->status->allowedTransitions() as $value) {
            $status = OrderStatus::from($value);
            $targets[$value] = $status->label();
        }

        return $targets;
    }

    /** Whether the current status is one from which fulfilment may start. */
    public function canFulfil(Order $order): bool
    {
        return $order->status->isFulfilable() && $order->isPaid();
    }
}
