<?php

namespace App\Services\Emails;

use App\Enums\EmailTemplate as T;
use App\Support\RichText;

/** The words of every email until an admin changes them, and what "Reset to default" brings back. */
final class EmailDefaults
{
    public static function for(T $template): EmailWords
    {
        $questions = '<p>Questions? Call us at {{store_phone}}.</p>';
        $ending = '<p>Regards,</p><p>{{store_name}}</p>';
        $claim = '{{outcome}}|{{inquiry_details}}|{{customer_notes}}|{{claim_button}}';

        return match ($template) {
            T::OrderConfirmation => self::words(
                'Your order #{{order_number}} at {{store_name}}',
                'Thanks, {{first_name}}! Your order is in.',
                '<p>Order <strong>#{{order_number}}</strong> at {{store_name}}.</p>'
                .'<p><strong>{{order_type_title}}:</strong> {{requested_time}}</p><p><strong>Payment:</strong> {{how_to_pay}}</p>'
                .'<p>{{id_check}}</p><p>{{order_details}}</p><p>{{account_note}}</p>'
                .'<p>Questions or need to cancel? Call us at {{store_phone}}.</p>',
            ),
            T::OrderBeingPacked => self::status('we’re packing your order', '<p>We have accepted your order and are getting it ready.</p>'),
            T::OrderReadyForPickup => self::status('your order is ready for pickup', '<p>Pick it up at {{store_name}}, {{store_address}}.</p><p>{{payment_due}}</p><p>{{id_check}}</p>'),
            T::OrderPacked => self::status('your order is packed', '<p>It is waiting for the driver to collect it.</p>'),
            T::OrderOutForDelivery => self::status('your order is on its way', '<p>The driver has your order.</p><p>{{payment_due}}</p><p>{{id_check}}</p>'),
            T::OrderPickedUp => self::status('your order was picked up', '<p>Thank you for shopping with us.</p>'),
            T::OrderDelivered => self::status('your order was delivered', '<p>Thank you for shopping with us.</p>'),
            T::OrderDeliveryFailed => self::status('we could not deliver your order', '<p>It is back at our store. Please call us to arrange what happens next.</p>'),
            T::OrderSendingAgain => self::status('we are sending your order again', '<p>We are arranging a new delivery. You get another email when the driver has your order.</p>'),
            T::OrderCourierPickedUp => self::status('your order is on its way', '<p>A DoorDash driver has your order.</p><p>{{tracking_button}}</p><p>{{payment_due}}</p><p>{{id_check}}</p>'),
            T::OrderCourierDelivered => self::status('your order was delivered', '<p>DoorDash delivered it. Thank you for shopping with us.</p>'),
            T::OrderCourierCancelled => self::status('your DoorDash delivery was cancelled', '<p>Only the delivery with DoorDash was cancelled, not your order. We will let you know what happens next.</p>'),
            T::OrderCourierReturning => self::status('your order is coming back to our store', '<p>The DoorDash driver could not deliver your order and is bringing it back to our store.</p>'),
            T::OrderCourierReturned => self::status('your order is back at our store', '<p>The DoorDash driver could not deliver it. Please call us to arrange what happens next.</p>'),
            T::OrderCancelled => self::status('your order was cancelled', '<p>Nothing more will happen with this order.</p>'),
            T::OrderRefunded => self::status('your order was refunded', '<p>We refunded the full amount of {{order_total}}.</p>'),

            T::BookingConfirmed => self::words(
                'You’re on the list: {{event_title}}',
                'You’re on the list',
                '<p>Thanks, {{guest_name}}. Your booking is confirmed. We look forward to seeing you.</p>'
                .'<p>{{event_details}}</p><p>You must be 21 or older.</p><p>{{event_button}}</p><p>{{cancel_booking}}</p>',
            ),
            T::EventChanged => self::words(
                'Changed: {{event_title}}',
                'An event you’re coming to has changed',
                '<p>Hi {{guest_name}}, please check the details below. Your booking still counts. {{cancel_hint}}</p>'
                .'<p>{{event_details}}</p><p>You must be 21 or older.</p><p>{{event_button}}</p><p>{{cancel_booking}}</p>',
            ),
            T::EventCancelled => self::words(
                'Cancelled: {{event_title}}',
                'This event is cancelled',
                '<p>Hi {{guest_name}}, we’re sorry: this event will not take place. You don’t need to do anything.</p><p>{{event_details}}</p>'.$questions,
            ),

            T::InquiryNote => self::words('Your {{inquiry_title}}', 'Your {{inquiry_title}}', self::lines('{{status_box}}|{{note}}|{{inquiry_details}}').$questions),
            T::ClaimNote => self::words('Your {{inquiry_title}}', 'Your {{inquiry_title}}', self::lines('{{status_box}}|{{note}}|{{outcome}}|{{inquiry_details}}|{{claim_button}}').$questions),
            T::ClaimResolved => self::words('Your {{inquiry_title}} is resolved', 'Your {{inquiry_title}}', self::lines('{{status_box}}|'.$claim).$questions),
            T::ClaimRejected => self::words('Your {{inquiry_title}} is rejected', 'Your {{inquiry_title}}', self::lines('{{status_box}}|'.$claim).$questions),

            T::VerifyEmail => self::words(
                'Verify your email address',
                'Verify your email address',
                '<p>Hello!</p><p>Please click the button below to verify your email address.</p><p>{{verify_button}}</p>'
                .'<p>If you did not create an account, no further action is required.</p>'.$ending,
            ),
            T::ResetPassword => self::words(
                'Reset your password',
                'Reset your password',
                '<p>Hello!</p><p>You are receiving this email because we received a password reset request for your account.</p><p>{{reset_button}}</p>'
                .'<p>This password reset link will expire in {{link_minutes}} minutes.</p><p>If you did not request a password reset, no further action is required.</p>'.$ending,
            ),
            T::FinishAccount => self::words(
                'Finish your account at {{store_name}}',
                'See your order in your account',
                '<p>Order #{{order_number}} was placed with this email address. Set a password to confirm your email and see the order in your account.</p><p>{{password_button}}</p>'
                .'<p>This link works for {{link_minutes}} minutes. After that, choose "Forgot your password?" on the sign-in page to get a new one.</p>'
                .'<p>If you didn\'t place this order, you can ignore this email.</p><p>{{store_name}}</p>',
            ),

            T::StoreNewOrder => self::words(
                'New web order #{{order_number}} ({{order_type}})',
                'New web order #{{order_number}}',
                '<p><strong>{{order_type_title}}:</strong> {{requested_time}}</p><p><strong>Payment:</strong> {{how_to_pay}}</p><p>{{id_check}}</p><p>{{order_details}}</p>',
            ),
            T::StoreCourierReturning => self::returned('DoorDash is bringing order #{{order_number}} back', 'The driver could not deliver the order and is on the way back to the store.'),
            T::StoreCourierReturned => self::returned('DoorDash brought order #{{order_number}} back', 'Check that the order is complete. Its status is now Delivery failed. Open the order and press “Send again” to deliver it again, or “Cancel order” to cancel it.'),
            T::StoreNewClaim => self::words(
                'New {{claim_method}} claim: order {{order_number}}',
                'New delivery or shipping claim',
                '<p>Sent from the Delivery &amp; Shipping Claims page. Check the order number and customer before you act on it. Reply to this email to answer the customer.</p><p>{{claim_details}}</p>',
            ),
            T::StoreNewInquiry => self::words(
                'New event enquiry: {{event_type}}, {{event_date}}',
                'New event enquiry',
                '<p>Sent from the Weddings, Parties &amp; Events page. Reply to this email to answer {{first_name}}.</p><p>{{inquiry_details}}</p>',
            ),
            T::StoreNewBooking => self::booking('New booking'),
            T::StoreBookingCancelled => self::booking('Booking cancelled'),
        };
    }

    private static function status(string $news, string $text): EmailWords
    {
        return self::words(
            'Order #{{order_number}}: '.$news,
            '{{first_name}}, '.$news.'.',
            '<p>{{status_box}}</p><p>Order <strong>#{{order_number}}</strong> at {{store_name}}.</p>'.$text.'<p>{{order_details}}</p><p>Questions? Call us at {{store_phone}}.</p>',
        );
    }

    /** To the store, about an order that DoorDash could not deliver. */
    private static function returned(string $title, string $text): EmailWords
    {
        return self::words(
            $title,
            $title,
            '<p>'.$text.'</p><p><strong>Reason:</strong> {{delivery_reason}}</p><p><strong>DoorDash delivery ID:</strong> {{delivery_id}}</p>'
            .'<p><strong>Customer:</strong> {{customer_name}}, {{customer_phone}}</p><p>{{order_button}}</p><p>{{order_details}}</p>',
        );
    }

    private static function booking(string $title): EmailWords
    {
        return self::words(
            $title.': {{event_title}}, {{event_date}}',
            $title,
            '<p>Reply to this email to write to {{customer_name}}.</p><p>{{booking_details}}</p><p>{{guest_list_button}}</p>',
        );
    }

    /** "{{a}}|{{b}}" as a line each. */
    private static function lines(string $blocks): string
    {
        return '<p>'.str_replace('|', '</p><p>', $blocks).'</p>';
    }

    /** In the form RichText saves, so that words sent back unchanged are seen as the default. */
    private static function words(string $subject, string $title, string $body): EmailWords
    {
        return new EmailWords($subject, $title, (string) RichText::clean($body));
    }
}
