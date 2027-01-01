<?php

namespace App\Services\Emails;

use App\Enums\EmailTemplate as T;
use App\Services\Orders\OrderPresenter;
use App\Services\Settings\StoreDetails;
use App\Services\Settings\StoreSettings;
use Carbon\CarbonImmutable;

/** Made-up customers, orders, events and claims for the preview and the test email. Never real data, and no link does anything. */
class EmailSamples
{
    public function __construct(private readonly StoreDetails $store) {}

    public function for(T $template): EmailValues
    {
        return match ($template) {
            T::OrderConfirmation => EmailContent::order($this->order(true), inAccount: true),
            T::StoreNewOrder => EmailContent::order($this->order(true)),
            T::OrderBeingPacked => EmailContent::order($this->order(true), 'Being packed'),
            T::OrderReadyForPickup => EmailContent::order($this->order(false), 'Ready for pickup'),
            T::OrderPacked => EmailContent::order($this->order(true), 'Packed'),
            T::OrderOutForDelivery => EmailContent::order($this->order(true), 'Out for delivery'),
            T::OrderPickedUp => EmailContent::order($this->order(false, 'Paid on '.$this->day()->format('F j, Y')), 'Picked up'),
            T::OrderDelivered => EmailContent::order($this->order(true, 'Paid on '.$this->day()->format('F j, Y')), 'Delivered'),
            T::OrderDeliveryFailed => EmailContent::order($this->order(true), 'Delivery failed'),
            T::OrderSendingAgain => EmailContent::order($this->order(true), 'Sending again'),
            T::OrderCourierPickedUp => EmailContent::order($this->doorDashOrder(), 'Out for delivery', trackingUrl: url('/').'#sample-tracking'),
            T::OrderCourierDelivered => EmailContent::order($this->doorDashOrder('Paid on '.$this->day()->format('F j, Y')), 'Delivered'),
            T::OrderCourierCancelled => EmailContent::order($this->doorDashOrder(), 'DoorDash delivery cancelled'),
            T::OrderCourierReturning => EmailContent::order($this->doorDashOrder(), 'Coming back to our store'),
            T::OrderCourierReturned => EmailContent::order($this->doorDashOrder(), 'Back at our store'),
            T::StoreCourierReturning, T::StoreCourierReturned => EmailContent::order($this->doorDashOrder(), reason: 'Customer not available', deliveryId: '100123-sample', adminUrl: url('/').'#sample-order'),
            T::OrderCancelled => EmailContent::order($this->order(false, 'Voided'), 'Cancelled'),
            T::OrderRefunded => EmailContent::order($this->order(false, 'Refunded'), 'Refunded'),
            T::BookingConfirmed, T::EventChanged => $this->booking(),
            T::EventCancelled => $this->booking(canCancel: false),
            T::StoreNewBooking, T::StoreBookingCancelled => $this->booking(forStore: true),
            T::InquiryNote => $this->inquiry('Confirmed', 'We can do this. Shall we call you on Friday?'),
            T::ClaimNote => $this->claim('Pending', note: 'Could you send us a photo of the bottle?'),
            T::ClaimResolved => $this->claim('Resolved', ['title' => 'How we resolved it', 'body' => 'A new bottle is on its way to you.']),
            T::ClaimRejected => $this->claim('Rejected', ['title' => 'Why we rejected it', 'body' => 'We could not find an order with this number.']),
            T::StoreNewClaim => $this->claim(),
            T::StoreNewInquiry => $this->inquiry(),
            T::VerifyEmail, T::ResetPassword, T::FinishAccount => EmailContent::account(...AccountEmails::button($template),
                url: url('/').'#sample-link', firstName: 'Dana', minutes: 60, orderNumber: $template === T::FinishAccount ? 100123 : null),
        };
    }

    private function day(): CarbonImmutable
    {
        return CarbonImmutable::now(StoreSettings::timezone());
    }

    /** @return array<string, mixed> the parts of OrderPresenter::forEmail() that emails use */
    private function order(bool $delivery, string $paid = 'Not paid yet'): array
    {
        $home = ['Dana Reed', '100 Sample Street', 'Lebanon, TN 37087'];

        return [
            'number' => '#100123',
            'firstName' => 'Dana',
            'contact' => 'Dana Reed',
            'email' => 'dana@example.com',
            'phone' => '(615) 555-0100',
            'placedAt' => $this->day()->setTime(14, 30)->format('F j, Y, g:i A'),
            'delivery' => $delivery,
            'whenTitle' => $delivery ? 'Delivery' : 'Store pickup',
            'when' => $delivery ? 'Arriving within 1 hour' : 'Ready in about 15 minutes',
            'requested' => 'As soon as possible',
            'where' => $this->store->all()['name'].', '.$this->store->all()['address'],
            'idWhere' => $delivery ? 'at the door' : 'at pickup',
            'payment' => $delivery ? 'Pay the driver when your order arrives (cash or card).' : 'Pay at pickup (cash or card).',
            'items' => [
                ['name' => 'Sample Red Wine', 'image' => null, 'size' => '750ml', 'quantity' => 2, 'unitPrice' => '$20.00', 'tax' => '$3.90', 'total' => '$40.00'],
                ['name' => 'Sample Bourbon', 'image' => null, 'size' => '1L', 'quantity' => 1, 'unitPrice' => '$35.00', 'tax' => '$3.41', 'total' => '$35.00'],
            ],
            'subtotal' => '$75.00',
            'promos' => [],
            'fee' => 'Free',
            'taxRate' => '9.75%',
            'tax' => '$7.31',
            'tip' => null,
            'total' => '$82.31',
            'shipping' => $delivery ? $home : [],
            'instructions' => $delivery ? 'Ring the bell' : null,
            'billing' => $delivery ? $home : [],
            'payments' => [['method' => $delivery ? 'Cash on delivery (pay the driver)' : 'Pay at pickup', 'status' => $paid, 'due' => $paid === 'Not paid yet']],
            'notes' => null,
        ];
    }

    /** @return array<string, mixed> an order whose driver takes no money */
    private function doorDashOrder(string $paid = 'Not paid yet'): array
    {
        $order = $this->order(true, $paid);
        $order['payments'][0]['method'] = 'Pay the store';

        return ['courierTakesMoney' => false, 'payment' => OrderPresenter::payTheStore($this->store->all()['phone'])] + $order;
    }

    private function booking(bool $canCancel = true, bool $forStore = false): EmailValues
    {
        $day = $this->day()->addWeeks(2);
        $date = $day->format('D, M j, Y');
        $store = $this->store->all();
        $guest = ['Name' => 'Dana Reed', 'Email' => 'dana@example.com', 'Phone' => '(615) 555-0100', 'Guests' => '2', 'Booked now' => '12 of 20'];

        return EmailContent::booking(
            [
                'guest_name' => 'Dana Reed', 'customer_name' => 'Dana Reed', 'customer_email' => 'dana@example.com', 'customer_phone' => '(615) 555-0100',
                'event_title' => 'Sample Wine Tasting', 'event_date' => $date, 'event_time' => '6:00 PM to 8:00 PM', 'event_place' => $store['short_address'], 'guest_count' => '2',
            ],
            $forStore
                ? ['Event' => 'Sample Wine Tasting', 'Date' => $date.', 6:00 PM to 8:00 PM'] + $guest
                : ['Event' => 'Sample Wine Tasting', 'Date' => $date, 'Time' => '6:00 PM to 8:00 PM', 'Where' => $store['short_address'], 'Guests' => '2', 'Price' => 'Free'],
            url('/').'#sample-event',
            $canCancel ? ['url' => url('/').'#sample-link', 'until' => $day->subDays(2)->format('D, M j').', 6:00 PM'] : null,
            url('/').'#sample-list',
            $store['phone'],
        );
    }

    /** @param  string|null  $status  null: the email to the store */
    private function inquiry(?string $status = null, ?string $note = null): EmailValues
    {
        $day = $this->day()->addMonths(3);
        $store = ['first_name' => 'Dana', 'customer_email' => 'dana@example.com', 'customer_phone' => '(615) 555-0100', 'event_type' => 'Birthday or anniversary', 'event_date' => $day->format('M j, Y')];

        return EmailContent::inquiry(
            ['customer_name' => 'Dana Reed'] + ($status ? ['inquiry_title' => 'event inquiry #12', 'status' => $status] : $store),
            [
                'Name' => 'Dana Reed', 'Email' => 'dana@example.com', 'Phone' => '(615) 555-0100', 'Type of event' => 'Birthday or anniversary',
                'Event date' => $day->format('l, F j, Y'), 'Guests' => '40', 'Drinks' => 'Wine, Beer',
            ],
            ['Anything else', 'It is outdoors.'],
            note: $this->note($note),
        );
    }

    /**
     * @param  string|null  $status  null: the email to the store
     * @param  array{title: string, body: string}|null  $outcome
     */
    private function claim(?string $status = null, ?array $outcome = null, ?string $note = null): EmailValues
    {
        $store = $this->store->all()['name'];

        return EmailContent::inquiry(
            ['customer_name' => 'Dana Reed'] + ($status
                ? ['inquiry_title' => 'delivery claim #12', 'status' => $status]
                : ['customer_email' => 'dana@example.com', 'customer_phone' => '(615) 555-0100', 'claim_method' => 'delivery', 'order_number' => '100123']),
            [
                'Full Name' => 'Dana Reed', 'Email Address' => 'dana@example.com', 'Phone Number' => '(615) 555-0100', 'Order Number' => '100123',
                'Delivery Address' => '100 Sample Street, Lebanon, TN 37087', 'Delivery or Shipping' => 'Delivery', 'Claim Type' => 'Damage', 'How can we make it right?' => 'Replacement',
            ],
            ['Reason for Request', 'One bottle was broken.'],
            note: $this->note($note),
            outcome: $outcome,
            notes: $outcome ? [['body' => 'We are looking into it.', 'by' => $store.', '.$this->day()->format('M j, Y').' 10:00 AM']] : [],
            claimUrl: $status ? url('/').'#sample-claim' : null,
        );
    }

    /** @return array{title: string, body: string}|null */
    private function note(?string $body): ?array
    {
        return $body === null ? null : ['title' => 'Note from '.$this->store->all()['name'], 'body' => $body];
    }
}
