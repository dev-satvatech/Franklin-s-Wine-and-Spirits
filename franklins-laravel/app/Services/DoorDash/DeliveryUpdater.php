<?php

namespace App\Services\DoorDash;

use App\Enums\DeliveryMethod;
use App\Enums\DeliveryStatus;
use App\Enums\DoorDashAction;
use App\Enums\DoorDashLogStatus;
use App\Enums\OrderNotificationType;
use App\Enums\OrderStatus;
use App\Events\OrderActivity;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderStatusChange;
use App\Services\Orders\OrderWorkflow;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Takes in what DoorDash says about a delivery, from a webhook, an answer or the background check: saves it, moves the order when
 * the driver picked it up or delivered it, and sends the emails. The order and the delivery are locked while that happens, and a
 * status is only reached once, so two reports of the same thing change and email nothing twice.
 */
class DeliveryUpdater
{
    public function __construct(
        private readonly OrderWorkflow $workflow,
        private readonly CourierEmails $emails,
        private readonly DoorDashLogger $log,
    ) {}

    /**
     * @param  string  $word  DoorDash's status or event name
     * @param  array<string, mixed>  $data  DoorDash's fields about the delivery
     * @param  string|null  $eventKey  for a webhook: the same key again means the same event again
     * @param  bool  $sure  the answer to a question, so it may also say that a driver gave the delivery up
     */
    public function apply(Delivery $delivery, string $word, array $data, ?string $eventKey = null, bool $sure = false): DeliveryUpdate
    {
        $meaning = DoorDashWords::meaning($word);
        $to = $meaning === DeliveryStatus::Quoted ? null : $meaning;
        $orderChanges = [];

        $result = DB::transaction(function () use ($delivery, $word, $data, $eventKey, $sure, $to, &$orderChanges) {
            // Always the order first, as DoorDashBooking does, so the two never wait for each other.
            $order = Order::query()->lockForUpdate()->findOrFail($delivery->order_id);
            $trip = Delivery::query()->lockForUpdate()->findOrFail($delivery->getKey());
            $from = $trip->delivery_status;

            if ($eventKey !== null && $trip->events()->where('delivery_event_key', $eventKey)->exists()) {
                return new DeliveryUpdate($from, $from, 'Received before. Nothing was changed.', repeated: true);
            }

            $moves = $to !== null && $to !== $from && ($from->canBecome($to) || ($sure && $from === DeliveryStatus::Assigned && $to === DeliveryStatus::Requested))
                // While the order is on its way back, "cancelled" can be the old news that the delivery failed.
                && ! ($from === DeliveryStatus::Returning && $to === DeliveryStatus::Cancelled && ($data['cancellation_reason'] ?? null) !== 'failed_to_return');
            $late = $to !== null && $to !== $from && ! $moves;

            if ($eventKey !== null || $moves) {
                $trip->events()->create([
                    'delivery_event_key' => $eventKey,
                    'delivery_event_partner_status' => mb_substr($word, 0, 60),
                    'delivery_event_occurred_at' => self::happenedAt($to, $data, $eventKey !== null),
                ]);
            }
            $trip->delivery_checked_at = now();
            if (! $late) {
                $this->fill($trip, $word, $data);
            }
            if ($moves) {
                $trip->delivery_status = $to;
                $this->stamp($trip, $data, self::happenedAt($to, $data, $eventKey !== null));
            }
            $trip->save();

            if ($moves && $trip->delivery_environment->changesOrders()) {
                $orderChanges = $this->moveOrder($order, $trip, $to);
            }

            return new DeliveryUpdate($from, $trip->delivery_status, match (true) {
                $moves => 'The delivery is now: '.$to->label().'.',
                $late => 'Too late: the delivery was already '.Str::lower($from->label()).'. Nothing was changed.',
                default => 'Saved. The status stays '.Str::lower($from->label()).'.',
            });
        });

        $delivery->refresh()->load('order');
        if ($result->moved()) {
            $this->follow($delivery, $result->to, $orderChanges);
        }

        return $result;
    }

    /** Staff pressed "Cancel booking": the order stays Ready for pickup, and they know what comes next. */
    private static function cancelledByStaff(Delivery $delivery, DeliveryStatus $to): bool
    {
        return $to === DeliveryStatus::Cancelled && $delivery->delivery_cancel_emails_customer !== null;
    }

    /** Whether the order is still in the hands of this delivery: not sent another way, with a newer driver, or already marked as failed since. */
    private static function decides(Order $order, Delivery $trip): bool
    {
        return $order->order_delivery_method === DeliveryMethod::DoorDash
            && ! $order->deliveries()->holdingOrder()->whereKeyNot($trip->getKey())->exists()
            && ! $order->statusChanges()->where('order_status_change_to', OrderStatus::DeliveryFailed)
                ->where('order_status_change_created_at', '>=', $trip->delivery_booked_at ?? $trip->delivery_created_at)->exists();
    }

    /** @return list<OrderStatusChange> */
    private function moveOrder(Order $order, Delivery $trip, DeliveryStatus $to): array
    {
        if (in_array($to, [DeliveryStatus::Cancelled, DeliveryStatus::Returned], true)) {
            if (self::cancelledByStaff($trip, $to) || ! self::decides($order, $trip)) {
                return [];
            }
            $note = $trip->delivery_cancel_reason ?? ($to === DeliveryStatus::Cancelled ? 'DoorDash cancelled the delivery' : 'DoorDash brought the order back');

            return array_values(array_filter([$this->workflow->courierMoved($order, OrderStatus::DeliveryFailed, $note)]));
        }
        $steps = match ($to) {
            DeliveryStatus::PickedUp => [OrderStatus::OutForDelivery],
            // The pickup was never reported: the order goes through both steps.
            DeliveryStatus::Delivered => [OrderStatus::OutForDelivery, OrderStatus::Completed],
            default => [],
        };

        return array_values(array_filter(array_map(fn (OrderStatus $step) => $this->workflow->courierMoved($order, $step), $steps)));
    }

    /** What comes after saving: the log, staff notifications and emails. None of them can undo it. @param  list<\App\Models\OrderStatusChange>  $changes */
    private function follow(Delivery $delivery, DeliveryStatus $to, array $changes): void
    {
        $order = $delivery->order;
        $byStaff = self::cancelledByStaff($delivery, $to);
        $wanted = match ($to) {
            DeliveryStatus::PickedUp => OrderStatus::OutForDelivery,
            DeliveryStatus::Delivered => OrderStatus::Completed,
            DeliveryStatus::Cancelled => $byStaff ? null : OrderStatus::DeliveryFailed,
            DeliveryStatus::Returned => OrderStatus::DeliveryFailed,
            default => null,
        };

        if (! $delivery->delivery_environment->changesOrders()) {
            $would = match ($to) {
                DeliveryStatus::PickedUp => "Would move order #{$order->order_number} to Out for delivery and email the customer.",
                DeliveryStatus::Delivered => "Would complete order #{$order->order_number} and email the customer.",
                DeliveryStatus::Cancelled => $byStaff ? 'Would email the customer that the delivery was cancelled.'
                    : "Would move order #{$order->order_number} to Delivery failed, tell staff and email the customer that the delivery was cancelled.",
                DeliveryStatus::Returning => 'Would tell staff and email the customer and the store about the return.',
                DeliveryStatus::Returned => "Would move order #{$order->order_number} to Delivery failed, tell staff and email the customer and the store about the return.",
                default => null,
            };
            if ($would !== null) {
                $this->log->about($delivery, DoorDashAction::OrderUpdate, DoorDashLogStatus::Ignored, $would.' Sandbox changes nothing on the live website.');
            }

            return;
        }

        foreach ($changes as $change) {
            $this->log->about($delivery, DoorDashAction::OrderUpdate, DoorDashLogStatus::Success, "Order #{$order->order_number} moved from {$change->order_status_change_from->label()} to {$change->order_status_change_to->label()}.");
        }
        if ($wanted !== null && (end($changes) ?: null)?->order_status_change_to !== $wanted) {
            $this->log->about($delivery, DoorDashAction::OrderUpdate, DoorDashLogStatus::Ignored, "Order #{$order->order_number} was not changed, because it is {$order->order_status->label()}.");
        }

        try {
            $type = match ($to) {
                DeliveryStatus::Cancelled => $byStaff ? null : OrderNotificationType::CourierCancelled,
                DeliveryStatus::Returning, DeliveryStatus::Returned => OrderNotificationType::CourierReturning,
                default => null,
            };
            if ($type !== null) {
                event(new OrderActivity($type, $order, delivery: $delivery));
            }
            $this->emails->send($delivery, $to);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** @param  array<string, mixed>  $data */
    private function fill(Delivery $trip, string $word, array $data): void
    {
        $text = fn (string $key, int $length) => is_scalar($data[$key] ?? null) && trim((string) $data[$key]) !== '' ? mb_substr(trim((string) $data[$key]), 0, $length) : null;
        $money = fn (string $key) => is_numeric($data[$key] ?? null) ? Money::toDecimal((int) $data[$key]) : null;
        $url = $text('tracking_url', 2000);

        $trip->fill(array_filter([
            'delivery_partner_status' => mb_substr($word, 0, 60),
            'delivery_tracking_url' => $url !== null && str_starts_with($url, 'https://') ? $url : null,
            'delivery_support_reference' => $text('support_reference', 60),
            'delivery_dasher_name' => $text('dasher_name', 100),
            'delivery_fee_charged' => $money('fee'),
            'delivery_tax' => $money('tax'),
            'delivery_cancel_reason' => ($reason = $text('cancellation_reason', 200)) ? Str::ucfirst(str_replace('_', ' ', $reason)) : null,
            'delivery_pickup_eta' => self::time($data['pickup_time_estimated'] ?? null),
            'delivery_dropoff_eta' => self::time($data['dropoff_time_estimated'] ?? null),
        ], fn ($value) => $value !== null));
    }

    /** When it happened, and what a return costs. @param  array<string, mixed>  $data */
    private function stamp(Delivery $trip, array $data, CarbonImmutable $now): void
    {
        if (in_array($trip->delivery_status, [DeliveryStatus::PickedUp, DeliveryStatus::Delivered, DeliveryStatus::Returning, DeliveryStatus::Returned], true)) {
            $trip->delivery_picked_up_at ??= self::time($data['pickup_time_actual'] ?? null) ?? $now;
        }
        if ($trip->delivery_status === DeliveryStatus::Delivered) {
            $trip->delivery_delivered_at = self::time($data['dropoff_time_actual'] ?? null) ?? $now;
        }
        if ($trip->delivery_status === DeliveryStatus::Cancelled) {
            $trip->delivery_cancelled_at = $now;
        }
        if (in_array($trip->delivery_status, [DeliveryStatus::Returning, DeliveryStatus::Returned], true)) {
            $trip->delivery_return_fee ??= Money::toDecimal((int) round($trip->feeCents() * (float) config('doordash.return_fee_rate')));
        }
    }

    /**
     * When the driver picked up or delivered, as far as DoorDash says so. A webhook also has the time of its event. In an answer those
     * two fields are about the whole delivery, such as when it was booked, so there it is now.
     *
     * @param  array<string, mixed>  $data
     */
    private static function happenedAt(?DeliveryStatus $to, array $data, bool $webhook): CarbonImmutable
    {
        return self::time(match ($to) {
            DeliveryStatus::PickedUp => $data['pickup_time_actual'] ?? null,
            DeliveryStatus::Delivered => $data['dropoff_time_actual'] ?? null,
            default => null,
        }) ?? ($webhook ? self::time($data['updated_at'] ?? $data['created_at'] ?? null) : null) ?? CarbonImmutable::now();
    }

    /** DoorDash's times are in UTC. null for what is not a time of this century. */
    public static function time(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }
        try {
            $time = CarbonImmutable::parse($value, 'UTC')->utc();
        } catch (Throwable) {
            return null;
        }

        return $time->year >= 2000 && $time->year < 2038 ? $time : null;
    }
}
