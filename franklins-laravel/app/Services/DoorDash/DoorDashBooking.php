<?php

namespace App\Services\DoorDash;

use App\Enums\DeliveryMethod;
use App\Enums\DeliveryStatus;
use App\Enums\DoorDashAction;
use App\Enums\DoorDashEnvironment;
use App\Enums\DoorDashLogStatus;
use App\Models\Delivery;
use App\Models\DeliveryPartner;
use App\Models\Order;
use App\Models\User;
use App\Services\Orders\OrderWorkflow;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The DoorDash buttons on the order page: ask for a rate, book the driver for it, cancel the booking, look how it stands.
 *
 * A booking costs money, so it can't happen twice: the delivery is marked "booking" before DoorDash is asked, DoorDash knows it by
 * one ID, and when the answer gets lost DoorDash is asked whether the booking is there before staff can try again.
 */
class DoorDashBooking
{
    /** How long DoorDash keeps a rate. */
    private const QUOTE_SECONDS = 300;

    public function __construct(
        private readonly DoorDashSettings $settings,
        private readonly DoorDashClient $client,
        private readonly DoorDashRequest $request,
        private readonly DeliveryUpdater $updater,
        private readonly DoorDashLogger $log,
    ) {}

    /** Why no rate can be asked for this order now; null when it can. */
    public function problem(Order $order): ?string
    {
        return match (true) {
            ! $this->settings->enabled() => 'DoorDash is switched off on the Integrations page.',
            ! $this->settings->isReady() => "The DoorDash {$this->settings->environment()->label()} credentials are missing. Fill them in on the Integrations page.",
            ! OrderWorkflow::canChooseMethod($order) => 'A DoorDash driver can only be booked while a delivery order is Ready for pickup.',
            $this->hasDriver($order) => 'A DoorDash driver is already booked for this order.',
            default => $this->request->problem($order),
        };
    }

    /** @throws DoorDashException */
    public function rate(Order $order): Delivery
    {
        $environment = $this->settings->environment();
        if ($problem = $this->problem($order)) {
            $this->refuse($environment, DoorDashAction::Rate, $order, null, $problem);
        }

        // Before asking, so the time it took doesn't make a rate look newer than it is.
        $expires = now()->addSeconds(self::QUOTE_SECONDS);
        $id = $order->order_number.'-'.Str::lower(Str::random(12));
        $data = $this->client->quote($environment, $this->request->quote($order, $id, $environment), $order->order_number);

        return DB::transaction(function () use ($order, $environment, $id, $data, $expires) {
            Order::query()->lockForUpdate()->findOrFail($order->getKey());
            $this->forgetRates($order);

            return Delivery::create([
                'order_id' => $order->getKey(),
                'delivery_partner_id' => DeliveryPartner::query()->where('delivery_partner_code', DeliveryMethod::DoorDash->value)->value('delivery_partner_id'),
                'delivery_environment' => $environment,
                'delivery_external_delivery_id' => $id,
                'delivery_status' => DeliveryStatus::Quoted,
                'delivery_partner_status' => 'quote',
                'delivery_fee_quoted' => Money::toDecimal((int) $data['fee']),
                'delivery_tax' => Money::toDecimal((int) ($data['tax'] ?? 0)),
                'delivery_currency' => 'USD',
                'delivery_pickup_eta' => DeliveryUpdater::time($data['pickup_time_estimated'] ?? null),
                'delivery_dropoff_eta' => DeliveryUpdater::time($data['dropoff_time_estimated'] ?? null),
                'delivery_quote_expires_at' => $expires,
            ]);
        });
    }

    /** "Cancel" in the rate box. Nothing was booked, so DoorDash need not know. The log keeps the rate. */
    public function forgetRates(Order $order): void
    {
        $order->deliveries()->where('delivery_status', DeliveryStatus::Quoted)->whereNotNull('delivery_environment')->delete();
    }

    /** $tipCents: what staff entered for the driver. It may be more than the customer's tip; the order page warns about that. @throws DoorDashException */
    public function book(Order $order, int $deliveryId, User $staff, int $tipCents): Delivery
    {
        $environment = $this->settings->environment();
        $problem = null;
        $delivery = DB::transaction(function () use ($order, $deliveryId, $staff, $tipCents, $environment, &$problem) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->getKey());
            $delivery = $locked->deliveries()->lockForUpdate()->whereKey($deliveryId)->first();
            $problem = $this->problem($locked) ?? match (true) {
                $delivery === null, ! $delivery->isOpenQuote() => 'This rate has expired. Get a new one; nothing was booked.',
                $delivery->delivery_environment !== $environment => 'The DoorDash environment was changed on the Integrations page. Get a new rate; nothing was booked.',
                default => null,
            };
            if ($problem === null) {
                $delivery->update(['delivery_status' => DeliveryStatus::Booking, 'delivery_booked_at' => now(), 'delivery_booked_by' => $staff->getKey(), 'delivery_tip' => Money::toDecimal($tipCents)]);
            }

            return $delivery;
        });
        if ($problem !== null) {
            $this->refuse($environment, DoorDashAction::Booking, $order, $delivery, $problem);
        }

        try {
            $data = $this->client->accept($environment, $delivery->delivery_external_delivery_id, $order->order_number, $tipCents);
        } catch (DoorDashException $e) {
            // 409: DoorDash has it already, such as from a try whose answer got lost.
            if (! $e->uncertain && $e->httpStatus !== 409) {
                $this->notBooked($delivery, $e->getMessage());
                throw new DoorDashException($e->getMessage().' Nothing was booked.', $e->httpStatus);
            }

            return $this->settle($delivery);
        }
        $this->booked($delivery, $data);

        return $delivery;
    }

    /** Only while DoorDash looks for a driver; it refuses later, and then staff call its support. @throws DoorDashException */
    public function cancel(Delivery $delivery): void
    {
        if (! in_array($delivery->delivery_status, [DeliveryStatus::Requested, DeliveryStatus::Assigned], true)) {
            $this->refuse($delivery->delivery_environment, DoorDashAction::Cancellation, $delivery->order, $delivery, 'This delivery can’t be cancelled any more. It is: '.$delivery->delivery_status->label().'.');
        }

        // Marks it as cancelled by staff. Before asking: DoorDash's own message about it can be here first.
        $delivery->update(['delivery_cancel_emails_customer' => true]);
        try {
            $data = $this->client->cancel($delivery->delivery_environment, $delivery->delivery_external_delivery_id, $delivery->order?->order_number);
        } catch (DoorDashException $e) {
            if ($e->uncertain) {
                throw new DoorDashException('DoorDash did not confirm the cancellation. Press “Refresh status” in a minute to see if it is cancelled.', $e->httpStatus, uncertain: true);
            }
            $delivery->update(['delivery_cancel_emails_customer' => null]);
            throw $e->httpStatus === 409
                ? new DoorDashException('A driver has already accepted this delivery, so it can’t be cancelled here. Call DoorDash support.', 409)
                : $e;
        }
        $this->updater->apply($delivery, 'cancelled', ['cancellation_reason' => $data['cancellation_reason'] ?? 'Cancelled by the store'] + $data, sure: true);
    }

    /** Asks DoorDash how it stands. Also finishes a booking whose answer got lost. @throws DoorDashException */
    public function refresh(Delivery $delivery): Delivery
    {
        if ($delivery->delivery_status === DeliveryStatus::Booking) {
            return $this->settle($delivery);
        }
        $data = $this->client->delivery($delivery->delivery_environment, $delivery->delivery_external_delivery_id, $delivery->order?->order_number);
        $this->updater->apply($delivery, $data['delivery_status'], $data, sure: true);

        return $delivery;
    }

    /** Is the booking there? @throws DoorDashException when it is not, or nobody knows yet */
    private function settle(Delivery $delivery): Delivery
    {
        try {
            $data = $this->client->delivery($delivery->delivery_environment, $delivery->delivery_external_delivery_id, $delivery->order?->order_number);
        } catch (DoorDashException $e) {
            if ($e->httpStatus !== 404) {
                throw new DoorDashException('DoorDash did not confirm the booking, so it may be booked or not. The website keeps asking. Don’t book another driver until this page says how it went.', $e->httpStatus, uncertain: true);
            }
            $data = ['delivery_status' => 'quote'];
        }

        if (DoorDashWords::meaning($data['delivery_status']) === DeliveryStatus::Quoted) {
            $this->notBooked($delivery, 'DoorDash has no booking.');
            throw new DoorDashException('DoorDash did not answer in time and has no booking for this order. Get a new rate and try again.');
        }
        $this->booked($delivery, $data);

        return $delivery;
    }

    /** @param  array<string, mixed>  $data */
    private function booked(Delivery $delivery, array $data): void
    {
        $word = is_string($data['delivery_status'] ?? null) && ! in_array(DoorDashWords::meaning($data['delivery_status']), [null, DeliveryStatus::Quoted], true) ? $data['delivery_status'] : 'created';
        if ($delivery->delivery_environment->changesOrders()) {
            $delivery->order()->update(['order_delivery_method' => DeliveryMethod::DoorDash]);
        }
        $this->updater->apply($delivery, $word, $data, sure: true);
    }

    private function notBooked(Delivery $delivery, string $reason): void
    {
        // Unless a webhook said otherwise in the meantime.
        Delivery::query()->whereKey($delivery->getKey())->where('delivery_status', DeliveryStatus::Booking)
            ->update(['delivery_status' => DeliveryStatus::Failed, 'delivery_cancel_reason' => mb_substr($reason, 0, 250)]);
        $delivery->refresh();
    }

    /** A Sandbox delivery and a Production one don't know each other, so a test never keeps a real driver away. */
    private function hasDriver(Order $order): bool
    {
        return $order->deliveries()->active()->where('delivery_environment', $this->settings->environment())->exists();
    }

    /** @throws DoorDashException */
    private function refuse(DoorDashEnvironment $environment, DoorDashAction $action, Order $order, ?Delivery $delivery, string $problem): never
    {
        $this->log->write($environment, $action, DoorDashLogStatus::Failed, $problem, $order->order_number, $delivery?->delivery_external_delivery_id);

        throw new DoorDashException($problem);
    }
}
