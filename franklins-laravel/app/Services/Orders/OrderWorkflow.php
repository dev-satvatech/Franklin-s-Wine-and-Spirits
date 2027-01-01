<?php

namespace App\Services\Orders;

use App\Enums\DeliveryMethod;
use App\Enums\Fulfilment;
use App\Enums\OrderNotificationType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderActivity;
use App\Models\Order;
use App\Models\OrderStatusChange;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The owner's rules for order statuses (D057, 2026-12-22). Every status change goes through here.
 *
 * Delivery: received, being packed, ready for pickup, out for delivery, completed.
 * Pickup:   received, being packed, ready for pickup, completed.
 * One step at a time, never back, except that a delivery that did not work out becomes "delivery failed" (D119): staff send it again,
 * which makes it ready for pickup, or cancel it. An order can be cancelled until it goes out for delivery and after a failed delivery, and not while a DoorDash driver is booked for it. A completed or cancelled order
 * whose payment is marked paid can be refunded.
 *
 * Nothing is written to BottlePOS and no money is moved: the shop only takes cash or card in person, so a refund
 * here records one that staff have already given.
 */
class OrderWorkflow
{
    /** order_status_change_source: what DoorDash reported, not staff. */
    public const DOORDASH = 'doordash';

    /** The only statuses an order can be cancelled from: while it is out for delivery it can't be. */
    public const CANCELLABLE = [OrderStatus::Received, OrderStatus::BeingPacked, OrderStatus::ReadyForPickup, OrderStatus::DeliveryFailed];

    /** @return list<OrderStatus> the steps of a normal order, first to last */
    public static function steps(Fulfilment $fulfilment): array
    {
        return $fulfilment === Fulfilment::Delivery
            ? [OrderStatus::Received, OrderStatus::BeingPacked, OrderStatus::ReadyForPickup, OrderStatus::OutForDelivery, OrderStatus::Completed]
            : [OrderStatus::Received, OrderStatus::BeingPacked, OrderStatus::ReadyForPickup, OrderStatus::Completed];
    }

    /** The one step forward, or null when the order is finished. */
    public static function next(OrderStatus $status, Fulfilment $fulfilment): ?OrderStatus
    {
        $steps = self::steps($fulfilment);
        $at = array_search($status, $steps, true);

        return $at === false ? null : ($steps[$at + 1] ?? null);
    }

    public static function canCancel(Order $order): bool
    {
        return in_array($order->order_status, self::CANCELLABLE, true);
    }

    public static function canRefund(Order $order): bool
    {
        return in_array($order->order_status, [OrderStatus::Completed, OrderStatus::Cancelled], true)
            && $order->payments->contains('payment_status', PaymentStatus::Paid);
    }

    /**
     * Move an order one step forward. Completing it needs the 21+ ID check, and marks the payment paid: the
     * customer pays when the order is handed over. $method: the delivery method chosen with the "Out for delivery" button.
     *
     * @throws OrderWorkflowException
     */
    public function advance(Order $order, OrderStatus $to, User $staff, bool $idChecked = false, ?DeliveryMethod $method = null): OrderStatusChange
    {
        return $this->change($order, $to, $staff, null, function (Order $order) use ($to, $staff, $idChecked, $method) {
            if (self::next($order->order_status, $order->order_fulfilment) !== $to) {
                return false;
            }
            if ($to === OrderStatus::OutForDelivery && $method !== null) {
                $order->order_delivery_method = $method;
            }
            if ($to === OrderStatus::Completed) {
                if (! $idChecked) {
                    throw new OrderWorkflowException('Check the customer’s 21+ ID before completing the order.');
                }
                $order->order_id_checked_at = now();
                $order->order_id_checked_by = $staff->getKey();
                $this->movePayments($order, PaymentStatus::Pending, PaymentStatus::Paid, ['payment_paid_at' => now()]);
            }

            return true;
        });
    }

    /** An unpaid payment is voided. A paid one stays paid until the order is refunded. @throws OrderWorkflowException */
    public function cancel(Order $order, User $staff, ?string $reason = null): OrderStatusChange
    {
        return $this->change($order, OrderStatus::Cancelled, $staff, $reason, function (Order $order) {
            if (! self::canCancel($order)) {
                throw new OrderWorkflowException("Order #{$order->order_number} can’t be cancelled. Only New, Preparing, Ready for pickup and Delivery failed orders can be.");
            }
            if ($order->deliveries()->holdingOrder()->exists()) {
                throw new OrderWorkflowException('A DoorDash driver is booked for this order. Cancel the booking in the Delivery card first.');
            }
            $this->movePayments($order, PaymentStatus::Pending, PaymentStatus::Voided);

            return true;
        });
    }

    /** The delivery method can be chosen while a delivery is Ready for pickup: packed, but not with a driver yet. */
    public static function canChooseMethod(Order $order): bool
    {
        return $order->order_fulfilment === Fulfilment::Delivery && $order->order_status === OrderStatus::ReadyForPickup;
    }

    /** Saves who will deliver the order. It does not contact Uber or DoorDash (App\Services\DoorDash\DoorDashBooking does). @throws OrderWorkflowException */
    public function chooseMethod(Order $order, DeliveryMethod $method): void
    {
        DB::transaction(function () use ($order, $method) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->getKey());
            if (! self::canChooseMethod($locked)) {
                throw new OrderWorkflowException('The delivery method can only be chosen while a delivery order is Ready for pickup.');
            }
            if ($method !== DeliveryMethod::DoorDash && $locked->deliveries()->holdingOrder()->exists()) {
                throw new OrderWorkflowException('A DoorDash driver is booked for this order. Cancel the booking first.');
            }
            $locked->order_delivery_method = $method;
            $locked->save();
        });

        $order->refresh();
    }

    /** Staff can only say that of an order that is with the driver. */
    public static function canFail(Order $order): bool
    {
        return $order->order_status === OrderStatus::OutForDelivery;
    }

    /**
     * The delivery failed at the door (no valid ID, nobody home). Next it is sent again or cancelled. The payment stays as it was.
     *
     * @throws OrderWorkflowException
     */
    public function failDelivery(Order $order, User $staff, ?string $reason = null): OrderStatusChange
    {
        return $this->change($order, OrderStatus::DeliveryFailed, $staff, $reason, fn (Order $order) => self::canFail($order));
    }

    public static function canSendAgain(Order $order): bool
    {
        return $order->order_status === OrderStatus::DeliveryFailed;
    }

    /** "Send again": back to Ready for pickup, where the delivery method is chosen and a driver is booked. @throws OrderWorkflowException */
    public function sendAgain(Order $order, User $staff): OrderStatusChange
    {
        return $this->change($order, OrderStatus::ReadyForPickup, $staff, null, fn (Order $order) => self::canSendAgain($order));
    }

    /**
     * What DoorDash did with the order: picked it up, delivered it, or failed to. An order that is not right before $to stays as it is.
     * Nobody of the store checked an ID or took money, so neither is recorded: a payment that is due stays due.
     */
    public function courierMoved(Order $order, OrderStatus $to, ?string $note = null): ?OrderStatusChange
    {
        $from = match ($to) {
            OrderStatus::OutForDelivery => [OrderStatus::ReadyForPickup],
            OrderStatus::Completed => [OrderStatus::OutForDelivery],
            // A driver can be cancelled before the pickup.
            OrderStatus::DeliveryFailed => [OrderStatus::ReadyForPickup, OrderStatus::OutForDelivery],
        };
        if ($order->order_fulfilment !== Fulfilment::Delivery || ! in_array($order->order_status, $from, true)) {
            return null;
        }

        return $this->change($order, $to, null, $note, fn (Order $order) => in_array($order->order_status, $from, true), self::DOORDASH);
    }

    /** The customer paid an order that DoorDash delivers: at the store or by phone, because its drivers take no money. */
    public static function canRecordPayment(Order $order): bool
    {
        return ! in_array($order->order_status, [OrderStatus::Cancelled, OrderStatus::Refunded], true)
            && $order->payments->contains('payment_status', PaymentStatus::Pending);
    }

    /** "Payment Received". Changes only the payment, whatever the delivery does. @throws OrderWorkflowException */
    public function recordPayment(Order $order, User $staff): void
    {
        DB::transaction(function () use ($order, $staff) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->getKey());
            if (! self::canRecordPayment($locked)) {
                throw new OrderWorkflowException("Order #{$locked->order_number} has no payment to record. Someone else may have done it already.");
            }
            $this->movePayments($locked, PaymentStatus::Pending, PaymentStatus::Paid, ['payment_paid_at' => now(), 'payment_recorded_by' => $staff->getKey()]);
        });

        $order->refresh();
    }

    /** Record that staff gave the whole payment back. @throws OrderWorkflowException */
    public function refund(Order $order, User $staff, ?string $reason = null): OrderStatusChange
    {
        return $this->change($order, OrderStatus::Refunded, $staff, $reason, function (Order $order) {
            if (! self::canRefund($order)) {
                return false;
            }
            $this->movePayments($order, PaymentStatus::Paid, PaymentStatus::Refunded);

            return true;
        });
    }

    /**
     * Checks and saves inside one transaction with the order row locked, so two people pressing buttons at the same
     * moment can't both change it.
     *
     * @param  callable(Order): bool  $apply  checks the rule on the locked order and makes the other changes; false = not allowed
     */
    private function change(Order $order, OrderStatus $to, ?User $staff, ?string $note, callable $apply, ?string $source = null): OrderStatusChange
    {
        $change = DB::transaction(function () use ($order, $to, $staff, $note, $apply, $source) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->getKey());
            $from = $locked->order_status;

            if (! $apply($locked)) {
                throw new OrderWorkflowException("Order #{$locked->order_number} can’t be changed that way. Its status may have changed since you opened the page.");
            }

            $locked->order_status = $to;
            $locked->save();

            return $locked->statusChanges()->create([
                'user_id' => $staff?->getKey(),
                'order_status_change_source' => $source,
                'order_status_change_from' => $from,
                'order_status_change_to' => $to,
                'order_status_change_note' => $note,
            ]);
        });

        $order->refresh();

        $change->setRelation('order', $order);
        // DoorDash's own notification tells staff about it, with the reason (DeliveryUpdater).
        if ($to !== OrderStatus::DeliveryFailed || $source !== self::DOORDASH) {
            event(new OrderActivity(OrderNotificationType::forStatusChange($to), $order, $staff, $change));
        }

        return $change;
    }

    /** @param  array<string, mixed>  $also */
    private function movePayments(Order $order, PaymentStatus $from, PaymentStatus $to, array $also = []): void
    {
        $order->payments()->where('payment_status', $from)->get()
            ->each(fn ($payment) => $payment->update(['payment_status' => $to] + $also));
    }
}
