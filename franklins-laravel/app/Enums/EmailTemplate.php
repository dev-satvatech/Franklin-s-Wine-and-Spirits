<?php

namespace App\Enums;

/**
 * Every email the website sends. The words are in App\Services\Emails\EmailDefaults until an admin changes them on the Emails page;
 * the changed ones and the on/off switch are in the email_templates table. A new case needs default words, sample values
 * (EmailSamples) and a class that sends it. See docs/emails.md.
 */
enum EmailTemplate: string
{
    case OrderConfirmation = 'order_confirmation';
    case OrderBeingPacked = 'order_being_packed';
    case OrderReadyForPickup = 'order_ready_for_pickup';
    case OrderPacked = 'order_packed';
    case OrderOutForDelivery = 'order_out_for_delivery';
    case OrderPickedUp = 'order_picked_up';
    case OrderDelivered = 'order_delivered';
    case OrderDeliveryFailed = 'order_delivery_failed';
    case OrderSendingAgain = 'order_sending_again';
    case OrderCancelled = 'order_cancelled';
    case OrderRefunded = 'order_refunded';

    case OrderCourierPickedUp = 'order_courier_picked_up';
    case OrderCourierDelivered = 'order_courier_delivered';
    case OrderCourierCancelled = 'order_courier_cancelled';
    case OrderCourierReturning = 'order_courier_returning';
    case OrderCourierReturned = 'order_courier_returned';
    case StoreCourierReturning = 'store_courier_returning';
    case StoreCourierReturned = 'store_courier_returned';

    case BookingConfirmed = 'booking_confirmed';
    case EventChanged = 'event_changed';
    case EventCancelled = 'event_cancelled';

    case InquiryNote = 'inquiry_note';
    case ClaimNote = 'claim_note';
    case ClaimResolved = 'claim_resolved';
    case ClaimRejected = 'claim_rejected';

    case VerifyEmail = 'verify_email';
    case ResetPassword = 'reset_password';
    case FinishAccount = 'finish_account';

    case StoreNewOrder = 'store_new_order';
    case StoreNewClaim = 'store_new_claim';
    case StoreNewInquiry = 'store_new_inquiry';
    case StoreNewBooking = 'store_new_booking';
    case StoreBookingCancelled = 'store_booking_cancelled';

    /** The email about an order's new status; null for a new order, which gets the confirmation. DoorDash's deliveries have their own. */
    public static function forOrderStatus(OrderStatus $status, Fulfilment $fulfilment, bool $sendingAgain = false, ?DeliveryMethod $method = null): ?self
    {
        $delivery = $fulfilment === Fulfilment::Delivery;
        $doorDash = $delivery && $method === DeliveryMethod::DoorDash;

        return match (true) {
            $sendingAgain => self::OrderSendingAgain,
            $status === OrderStatus::Received => null,
            $status === OrderStatus::BeingPacked => self::OrderBeingPacked,
            $status === OrderStatus::ReadyForPickup => $delivery ? self::OrderPacked : self::OrderReadyForPickup,
            $status === OrderStatus::OutForDelivery => $doorDash ? self::OrderCourierPickedUp : self::OrderOutForDelivery,
            $status === OrderStatus::Completed => $doorDash ? self::OrderCourierDelivered : ($delivery ? self::OrderDelivered : self::OrderPickedUp),
            $status === OrderStatus::DeliveryFailed => self::OrderDeliveryFailed,
            $status === OrderStatus::Cancelled => self::OrderCancelled,
            $status === OrderStatus::Refunded => self::OrderRefunded,
        };
    }

    /** The email that tells a customer their claim has this status; null: this status sends none. */
    public static function forClaimStatus(InquiryStatus $status): ?self
    {
        return match ($status) {
            InquiryStatus::Resolved => self::ClaimResolved,
            InquiryStatus::Rejected => self::ClaimRejected,
            default => null,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::OrderConfirmation => 'Order confirmation',
            self::OrderBeingPacked => 'Being packed',
            self::OrderReadyForPickup => 'Ready for pickup',
            self::OrderPacked => 'Packed for delivery',
            self::OrderOutForDelivery => 'Out for delivery',
            self::OrderPickedUp => 'Picked up',
            self::OrderDelivered => 'Delivered',
            self::OrderDeliveryFailed => 'Delivery failed',
            self::OrderSendingAgain => 'Sending again',
            self::OrderCourierPickedUp => 'DoorDash: picked up',
            self::OrderCourierDelivered => 'DoorDash: delivered',
            self::OrderCourierCancelled => 'DoorDash: cancelled',
            self::OrderCourierReturning => 'DoorDash: returning',
            self::OrderCourierReturned => 'DoorDash: returned',
            self::OrderCancelled => 'Order cancelled',
            self::OrderRefunded => 'Order refunded',
            self::BookingConfirmed => 'Booking confirmed',
            self::EventChanged => 'Event changed',
            self::EventCancelled => 'Event cancelled',
            self::InquiryNote => 'Note on an event inquiry',
            self::ClaimNote => 'Note on a claim',
            self::ClaimResolved => 'Claim resolved',
            self::ClaimRejected => 'Claim rejected',
            self::VerifyEmail => 'Verify your email',
            self::ResetPassword => 'Reset your password',
            self::FinishAccount => 'Finish your account',
            self::StoreNewOrder => 'New web order',
            self::StoreCourierReturning => 'DoorDash: returning, to the store',
            self::StoreCourierReturned => 'DoorDash: returned, to the store',
            self::StoreNewClaim => 'New claim',
            self::StoreNewInquiry => 'New event inquiry',
            self::StoreNewBooking => 'New booking',
            self::StoreBookingCancelled => 'Booking cancelled',
        };
    }

    /** When it is sent, for the Emails page. */
    public function description(): string
    {
        return match ($this) {
            self::OrderConfirmation => 'After an order is placed on the website',
            self::OrderBeingPacked => 'When staff accept an order',
            self::OrderReadyForPickup => 'When a pickup order is ready',
            self::OrderPacked => 'When a delivery order is ready for its driver',
            self::OrderOutForDelivery => 'When the driver leaves with the order. DoorDash’s drivers have their own email',
            self::OrderPickedUp => 'When a pickup order is handed over',
            self::OrderDelivered => 'When a delivery order is handed over. DoorDash’s deliveries have their own email',
            self::OrderDeliveryFailed => 'When staff press “Delivery failed”. DoorDash’s failed deliveries have their own emails',
            self::OrderSendingAgain => 'When staff press “Send again” after a failed delivery',
            self::OrderCourierPickedUp => 'When a DoorDash driver has the order, with the link to follow it',
            self::OrderCourierDelivered => 'When DoorDash has delivered the order',
            self::OrderCourierCancelled => 'When a booked DoorDash driver is cancelled. The order becomes Delivery failed, not cancelled',
            self::OrderCourierReturning => 'When a DoorDash driver can’t deliver and brings the order back',
            self::OrderCourierReturned => 'When a DoorDash driver has brought the order back to the store',
            self::OrderCancelled => 'When staff cancel an order',
            self::OrderRefunded => 'When an admin records a refund',
            self::BookingConfirmed => 'After a guest books a place at an event',
            self::EventChanged => 'When staff press “Email the guests” after a change',
            self::EventCancelled => 'When staff press “Email the guests” after cancelling the event',
            self::InquiryNote => 'When staff email a note on a Weddings & Parties inquiry',
            self::ClaimNote => 'When staff email a note on a delivery or shipping claim',
            self::ClaimResolved => 'When staff resolve a claim',
            self::ClaimRejected => 'When staff reject a claim',
            self::VerifyEmail => 'After signing up, and when a new link is asked for',
            self::ResetPassword => 'When someone forgot their password, customers and staff',
            self::FinishAccount => 'After a guest’s first order, to set a password',
            self::StoreNewOrder => 'After an order is placed on the website',
            self::StoreCourierReturning => 'When a DoorDash driver can’t deliver and brings the order back',
            self::StoreCourierReturned => 'When a DoorDash driver has brought the order back to the store',
            self::StoreNewClaim => 'When the Delivery & Shipping Claims form is sent',
            self::StoreNewInquiry => 'When the Weddings, Parties & Events form is sent',
            self::StoreNewBooking => 'When a guest books on the website',
            self::StoreBookingCancelled => 'When a guest cancels their booking',
        };
    }

    public function group(): EmailTemplateGroup
    {
        return match ($this) {
            self::OrderCourierPickedUp, self::OrderCourierDelivered, self::OrderCourierCancelled, self::OrderCourierReturning, self::OrderCourierReturned,
            self::StoreCourierReturning, self::StoreCourierReturned => EmailTemplateGroup::DoorDash,
            self::BookingConfirmed, self::EventChanged, self::EventCancelled => EmailTemplateGroup::Events,
            self::InquiryNote, self::ClaimNote, self::ClaimResolved, self::ClaimRejected => EmailTemplateGroup::Inquiries,
            self::VerifyEmail, self::ResetPassword, self::FinishAccount => EmailTemplateGroup::Account,
            self::StoreNewOrder, self::StoreNewClaim, self::StoreNewInquiry, self::StoreNewBooking, self::StoreBookingCancelled => EmailTemplateGroup::Store,
            default => EmailTemplateGroup::Orders,
        };
    }

    public function recipient(): string
    {
        return match (true) {
            $this->group() === EmailTemplateGroup::Store, $this === self::StoreCourierReturning, $this === self::StoreCourierReturned => 'Store',
            $this === self::ResetPassword => 'Customer or staff',
            default => 'Customer',
        };
    }

    /** Without the account emails nobody could confirm their email or get back into their account. */
    public function canBeDisabled(): bool
    {
        return $this->group() !== EmailTemplateGroup::Account;
    }

    /** What stops when it is switched off, for the emails where staff are asked first. */
    public function disableWarning(): ?string
    {
        return match ($this) {
            self::OrderConfirmation => 'Customers then get no email about the order they placed.',
            self::StoreNewOrder => 'The store then gets no email about new web orders. They still show in the Admin Panel.',
            default => null,
        };
    }

    /** The block that has to stay in the text, because its link is what the email is for. */
    public function requiredBlock(): ?string
    {
        return match ($this) {
            self::VerifyEmail => 'verify_button',
            self::ResetPassword => 'reset_button',
            self::FinishAccount => 'password_button',
            default => null,
        };
    }

    /** @return array<string, string> name => what it is, besides those every email has (EmailTemplates::STORE_VARIABLES) */
    public function variables(): array
    {
        $order = [
            'first_name' => 'Customer’s first name',
            'order_number' => 'Order number, without #',
            'order_date' => 'Date and time of the order',
            'order_total' => 'Total with tax',
            'order_type' => '“delivery” or “pickup”',
            'order_type_title' => '“Delivery” or “Store pickup”',
            'requested_time' => 'When it arrives or is ready',
            'how_to_pay' => 'Sentence about paying at the door or at pickup',
        ];
        $event = [
            'event_title' => 'Name of the event',
            'event_date' => 'Date of the event',
            'event_time' => 'Start and end time',
            'event_place' => 'Where it is',
            'guest_count' => 'Number of guests',
        ];
        $contact = ['customer_name' => 'Customer’s name', 'customer_email' => 'Customer’s email', 'customer_phone' => 'Customer’s phone number'];

        return match ($this) {
            self::BookingConfirmed, self::EventCancelled => ['guest_name' => 'Guest’s name'] + $event,
            self::EventChanged => ['guest_name' => 'Guest’s name'] + $event + ['cancel_hint' => 'Sentence that the guest can cancel; empty when they can’t any more'],
            self::InquiryNote, self::ClaimNote, self::ClaimResolved, self::ClaimRejected => [
                'customer_name' => 'Customer’s name',
                'inquiry_title' => 'For example “delivery claim #12”',
                'status' => 'Status as the customer reads it',
            ],
            self::VerifyEmail, self::ResetPassword => ['first_name' => 'First name', 'link_minutes' => 'How many minutes the link works'],
            self::FinishAccount => ['first_name' => 'First name', 'order_number' => 'Order number, without #', 'link_minutes' => 'How many minutes the link works'],
            self::StoreNewOrder => $contact + $order,
            self::StoreCourierReturning, self::StoreCourierReturned => $contact + $order + ['delivery_id' => 'DoorDash delivery ID', 'delivery_reason' => 'Why it came back, in DoorDash’s words'],
            self::StoreNewClaim => $contact + ['claim_method' => '“delivery” or “shipping”', 'order_number' => 'Order number the customer typed'],
            self::StoreNewInquiry => ['first_name' => 'Customer’s first name'] + $contact + ['event_type' => 'Type of event', 'event_date' => 'Date of the event'],
            self::StoreNewBooking, self::StoreBookingCancelled => $contact + $event,
            default => $order,
        };
    }

    /** @return array<string, string> name => what it is: ready-made parts, each on a line of its own */
    public function blocks(): array
    {
        $order = [
            'order_details' => 'Products, totals, addresses and payment',
            'payment_due' => 'Amount still to pay; nothing when paid',
            'id_check' => '21+ and photo ID',
        ];
        $event = ['event_details' => 'Table with the event and the booking'];
        $inquiry = [
            'status_box' => 'The status in a colored box',
            'outcome' => 'The reason, when there is one',
            'inquiry_details' => 'What the customer sent',
        ];

        return match ($this) {
            self::OrderConfirmation => $order + ['account_note' => 'Says that the order is in their account, when it was added to one'],
            self::StoreNewOrder => $order,
            self::StoreCourierReturning, self::StoreCourierReturned => $order + ['order_button' => 'Button to the order in the Admin Panel'],
            self::OrderCourierPickedUp => ['status_box' => 'The new status in a colored box', 'tracking_button' => 'Button to follow the driver; nothing when DoorDash gave no link'] + $order,
            self::BookingConfirmed, self::EventChanged => $event + ['event_button' => 'Button to the event’s page', 'cancel_booking' => 'Link and deadline to cancel, and the phone number'],
            self::EventCancelled => $event,
            self::InquiryNote => ['note' => 'The note'] + array_diff_key($inquiry, ['outcome' => 1]),
            self::ClaimNote => ['note' => 'The note'] + $inquiry + ['claim_button' => 'Button to the claim in My Account, when it is in one'],
            self::ClaimResolved, self::ClaimRejected => $inquiry + ['customer_notes' => 'All notes for the customer', 'claim_button' => 'Button to the claim in My Account, when it is in one'],
            self::VerifyEmail => ['verify_button' => 'Button with the link'],
            self::ResetPassword => ['reset_button' => 'Button with the link'],
            self::FinishAccount => ['password_button' => 'Button with the link'],
            self::StoreNewClaim => ['claim_details' => 'What the customer sent'],
            self::StoreNewInquiry => ['inquiry_details' => 'What the customer sent'],
            self::StoreNewBooking, self::StoreBookingCancelled => ['booking_details' => 'Table with the booking', 'guest_list_button' => 'Button to the guest list in the Admin Panel'],
            default => ['status_box' => 'The new status in a colored box'] + $order,
        };
    }
}
