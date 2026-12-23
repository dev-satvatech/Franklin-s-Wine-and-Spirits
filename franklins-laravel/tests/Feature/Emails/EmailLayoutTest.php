<?php

namespace Tests\Feature\Emails;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Mail\DeliveryClaimReceived;
use App\Mail\EventEnquiryReceived;
use App\Mail\OrderPlaced;
use App\Mail\OrderStatusChanged;
use App\Models\DeliveryClaim;
use App\Models\EventEnquiry;
use App\Models\Order;
use App\Models\PosItem;
use App\Models\User;
use App\Notifications\FinishYourAccount;
use App\Services\Settings\OptionService;
use App\Services\Settings\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Every email uses the same layout: logo, title, content, footer (P391). Sent through the test mailer, so as a mail app gets it. */
class EmailLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(OptionService::class)->set('store_name', "Franklin's Wine and Spirits");
        app(OptionService::class)->set('social_facebook', 'https://facebook.com/franklins');
        app(OptionService::class)->set('social_x', 'https://x.com/franklins');
    }

    private function order(): Order
    {
        $order = Order::factory()->create([
            'order_status' => OrderStatus::OutForDelivery, 'order_fulfilment' => 'delivery', 'order_total' => 50,
            'order_first_name' => 'Sam <b>', 'order_email' => 'sam@example.com', 'order_notes' => 'Ring twice',
        ]);
        $order->user()->associate(User::factory()->create())->save();
        $order->items()->create([
            'pos_item_id' => PosItem::factory()->create()->getKey(), 'order_item_name' => 'House Red', 'order_item_size_label' => '750ml',
            'order_item_unit_price' => 25, 'order_item_regular_price' => 25, 'order_item_quantity' => 2, 'order_item_line_total' => 50,
            'order_item_tax_rate' => 0, 'order_item_tax_amount' => 0,
        ]);
        $order->payments()->create(['payment_method' => PaymentMethod::Cod, 'payment_status' => PaymentStatus::Pending, 'payment_amount' => 50]);

        return $order;
    }

    /**
     * Send all of them.
     *
     * @return array<string, array{subject: string, title: string, contains: list<string>, html: string, text: ?string}>
     */
    protected function emails(): array
    {
        $order = $this->order();
        $number = $order->order_number;
        $user = User::factory()->unverified()->create(['email' => 'dana@example.com']);
        $claim = new DeliveryClaim([
            'delivery_claim_name' => 'Dana Reed', 'delivery_claim_email' => 'dana@example.com', 'delivery_claim_phone' => '(615) 555-0100',
            'delivery_claim_order_number' => '100007', 'delivery_claim_address' => '12 Main Street, Lebanon, TN 37087', 'delivery_claim_method' => 'Delivery',
            'delivery_claim_type' => 'Damage', 'delivery_claim_reason' => "One bottle broken\n<b>please help</b>", 'delivery_claim_wants' => 'Replacement',
        ]);
        $enquiry = new EventEnquiry([
            'event_enquiry_first_name' => 'Dana', 'event_enquiry_last_name' => 'Reed', 'event_enquiry_email' => 'dana@example.com', 'event_enquiry_phone' => '(615) 555-0100',
            'event_enquiry_type' => 'Wedding', 'event_enquiry_date' => '2027-06-05', 'event_enquiry_guests' => 1200, 'event_enquiry_drinks' => ['Wine', 'Beer'],
            'event_enquiry_details' => 'Outdoors',
        ]);

        $emails = [
            'order-customer' => [fn () => Mail::to('sam@example.com')->send(new OrderPlaced($order, inAccount: true)),
                "Your order #{$number} at ".config('store.name'), 'Thanks, Sam &lt;b&gt;! Your order is in.', ['2 × House Red, 750ml', '$50.00', 'Ring twice', 'href="'.route('account.orders').'"']],
            'order-store' => [fn () => Mail::to('store@example.com')->send(new OrderPlaced($order, forStore: true)),
                "New web order #{$number} (delivery)", "New web order #{$number}", ['sam@example.com', '2 × House Red, 750ml', '$50.00']],
            'order-status' => [fn () => Mail::to('sam@example.com')->send(new OrderStatusChanged($order, OrderStatus::OutForDelivery)),
                "Order #{$number}: your order is on its way", 'Sam &lt;b&gt;, your order is on its way.', ['To pay the driver:', '$50.00 (cash or card)', 'href="'.route('account.orders.show', $number).'"', 'See your order']],
            'claim-store' => [fn () => Mail::to('store@example.com')->send(new DeliveryClaimReceived($claim)),
                'New delivery claim: order 100007', 'New delivery or shipping claim', ['Dana Reed', 'Replacement', '&lt;b&gt;please help&lt;/b&gt;']],
            'enquiry-store' => [fn () => Mail::to('store@example.com')->send(new EventEnquiryReceived($enquiry)),
                'New event enquiry: Wedding, Jun 5, 2027', 'New event enquiry', ['1,200', 'Wine, Beer', 'Outdoors']],
            'finish-account' => [fn () => $user->notify(new FinishYourAccount('secret-token', $number)),
                'Finish your account at '.config('store.name'), 'See your order in your account', ["Order #{$number} was placed", 'password/', 'secret-token', 'Set your password', 'copy and paste the URL']],
            'verify-email' => [fn () => $user->sendEmailVerificationNotification(),
                'Verify your email address', 'Verify your email address', ['Hello!', 'signature=', 'If you did not create an account']],
            'reset-password' => [fn () => $user->sendPasswordResetNotification('secret-token'),
                'Reset your password', 'Reset your password', ['Hello!', 'secret-token', 'will expire in 60 minutes']],
        ];

        $transport = Mail::mailer()->getSymfonyTransport();
        $sent = [];
        foreach ($emails as $name => [$send, $subject, $title, $contains]) {
            $transport->flush();
            $send();
            $message = $transport->messages()->sole()->getOriginalMessage();
            $this->assertSame($subject, $message->getSubject(), $name);
            $sent[$name] = ['subject' => $subject, 'title' => $title, 'contains' => $contains, 'html' => $message->getHtmlBody(), 'text' => $message->getTextBody()];
        }

        return $sent;
    }

    public function test_every_email_has_the_shared_header_title_and_footer_around_its_own_content(): void
    {
        foreach ($this->emails() as $name => $email) {
            $html = html_entity_decode($email['html'], ENT_QUOTES | ENT_HTML5);
            $this->assertStringContainsString($email['title'], $email['html'], $name);
            $this->assertSame(1, preg_match_all('/<h1\b/', $email['html']), $name);

            $at = 0;
            foreach ([
                asset('assets/img/email/logo.png'), '#f3eff0', '<h1',
                'href="https://facebook.com/franklins"', 'assets/img/email/facebook.png', 'href="https://x.com/franklins"',
                'href="'.route('policy', 'terms-and-conditions').'"', 'href="'.route('policy', 'privacy-policy').'"', 'href="'.route('policy', 'return-and-refund-policy').'"',
                '© '.now(StoreSettings::timezone())->year." Franklin's Wine and Spirits. All rights reserved.", 'href="'.url('/').'"',
            ] as $part) {
                $next = strpos($html, $part, $at);
                $this->assertNotFalse($next, "{$name}: {$part}");
                $at = $next;
            }
            foreach ($email['contains'] as $part) {
                $this->assertStringContainsString($part, $email['html'], $name);
            }
            $this->assertStringNotContainsString('instagram.png', $email['html'], $name);
            $this->assertStringNotContainsString('<b>please help', $email['html'], $name);
        }
    }

    public function test_notification_emails_keep_a_plain_text_version(): void
    {
        $emails = $this->emails();

        foreach (['finish-account' => 'Set your password: http', 'verify-email' => 'Verify Email Address: http', 'reset-password' => 'Reset Password: http'] as $name => $link) {
            $this->assertStringContainsString('# '.$emails[$name]['title'], $emails[$name]['text']);
            $this->assertStringContainsString($link, $emails[$name]['text']);
            $this->assertStringNotContainsString('<t', $emails[$name]['text']);
        }
    }

    public function test_no_email_template_has_its_own_page_header_or_footer(): void
    {
        foreach (File::allFiles(resource_path('views/emails')) as $file) {
            $this->assertStringContainsString('<x-emails.layout', $file->getContents(), $file->getFilename());
            $this->assertDoesNotMatchRegularExpression('/<(html|body|h1|style)\b/i', $file->getContents(), $file->getFilename());
        }
    }
}
