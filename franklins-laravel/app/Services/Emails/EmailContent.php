<?php

namespace App\Services\Emails;

/**
 * The variables and blocks of each kind of email, from words that are ready to show. The real emails and the samples of the Emails
 * page both come through here, so a preview has the same parts as the email.
 */
final class EmailContent
{
    /**
     * @param  array<string, mixed>  $o  OrderPresenter::forEmail()
     * @param  string|null  $status  the words of the status box, for an email about a status
     * @param  string|null  $trackingUrl  DoorDash's page where the customer can follow the driver
     * @param  string|null  $reason  DoorDash's words, only for the store
     * @param  string|null  $adminUrl  the order in the Admin Panel, only for the store
     */
    public static function order(array $o, ?string $status = null, bool $inAccount = false, ?string $trackingUrl = null, ?string $reason = null, ?string $deliveryId = null, ?string $adminUrl = null): EmailValues
    {
        $unpaid = collect($o['payments'])->contains('due', true);

        return new EmailValues([
            'first_name' => $o['firstName'],
            'customer_name' => $o['contact'],
            'customer_email' => $o['email'],
            'customer_phone' => (string) $o['phone'],
            'order_number' => ltrim($o['number'], '#'),
            'order_date' => $o['placedAt'],
            'order_total' => $o['total'],
            'order_type' => $o['delivery'] ? 'delivery' : 'pickup',
            'order_type_title' => $o['whenTitle'],
            'requested_time' => $o['when'],
            'how_to_pay' => $o['payment'],
            'delivery_id' => (string) $deliveryId,
            'delivery_reason' => $reason ?: 'DoorDash gave no reason.',
        ], [
            'status_box' => $status === null ? '' : self::block('status-box', ['label' => 'Order status', 'status' => $status]),
            'payment_due' => $unpaid ? self::block('payment-due', ['delivery' => $o['delivery'], 'total' => $o['total'], 'instead' => ($o['courierTakesMoney'] ?? true) ? null : $o['payment']]) : '',
            'id_check' => self::block('id-check', ['where' => $o['idWhere']]),
            'order_details' => self::block('order-details', ['o' => $o]),
            'tracking_button' => $trackingUrl ? self::button('Track your delivery', $trackingUrl) : '',
            'order_button' => $adminUrl ? self::button('Open the order', $adminUrl) : '',
            'account_note' => $inAccount ? self::block('account-note') : '',
        ]);
    }

    /**
     * An event booking, for the guest or the store.
     *
     * @param  array<string, string>  $variables
     * @param  array<string, string>  $rows  label => value
     * @param  array{url: string, until: string|null}|null  $cancel  null: the guest can't cancel
     */
    public static function booking(array $variables, array $rows, string $eventUrl, ?array $cancel, string $guestListUrl, string $phone): EmailValues
    {
        $table = self::block('details', ['rows' => $rows]);

        return new EmailValues($variables + ['cancel_hint' => $cancel ? 'If you can’t make it, you can cancel it.' : ''], [
            'event_details' => $table,
            'booking_details' => $table,
            'event_button' => self::button('See the event', $eventUrl),
            'cancel_booking' => self::block('cancel-booking', ['cancel' => $cancel, 'phone' => $phone]),
            'guest_list_button' => self::button('Open the guest list', $guestListUrl),
        ]);
    }

    /**
     * An inquiry or claim, for the customer or the store.
     *
     * @param  array<string, string>  $variables
     * @param  array<string, string>  $rows  what the customer filled in
     * @param  array{0: string, 1: string|null}  $message  label and words of the long text
     * @param  array{title: string, body: string}|null  $note
     * @param  array{title: string, body: string}|null  $outcome
     * @param  list<array{body: string, by: string}>  $notes
     */
    public static function inquiry(array $variables, array $rows, array $message, ?array $note = null, ?array $outcome = null, array $notes = [], ?string $claimUrl = null): EmailValues
    {
        $details = fn (?string $title) => self::block('details', ['title' => $title, 'rows' => $rows, 'message' => $message]);
        $forCustomer = isset($variables['status']);

        return new EmailValues($variables, [
            'status_box' => $forCustomer ? self::block('status-box', ['label' => 'Status', 'status' => $variables['status']]) : '',
            'note' => $note ? self::block('note', $note) : '',
            'outcome' => $outcome ? self::block('note', $outcome) : '',
            'inquiry_details' => $details($forCustomer ? 'What you sent us' : null),
            'claim_details' => $details(null),
            'customer_notes' => $notes ? self::block('notes', ['notes' => $notes]) : '',
            'claim_button' => $claimUrl ? self::button('View your claim', $claimUrl) : '',
        ]);
    }

    /** An account email: its button is the only way to what it is for. */
    public static function account(string $block, string $label, string $url, string $firstName, int $minutes, ?int $orderNumber = null): EmailValues
    {
        return new EmailValues(
            ['first_name' => $firstName, 'link_minutes' => (string) $minutes, 'order_number' => (string) $orderNumber],
            [$block => self::button($label, $url)],
            ['label' => $label, 'url' => $url],
        );
    }

    private static function button(string $label, string $url): string
    {
        return self::block('button', ['label' => $label, 'url' => $url]);
    }

    /** @param  array<string, mixed>  $data */
    private static function block(string $name, array $data = []): string
    {
        return trim(view('components.emails.blocks.'.$name, $data)->render());
    }
}
