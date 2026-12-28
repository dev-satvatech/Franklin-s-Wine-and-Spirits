<?php

namespace App\Services\Admin;

use App\Enums\InquiryActivityType;
use App\Enums\InquiryNoteType;
use App\Models\Contracts\Inquiry;
use App\Models\DeliveryClaim;
use App\Models\EventEnquiry;
use App\Models\InquiryActivity;
use App\Models\InquiryNote;
use App\Models\Order;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** The Admin Panel's page of one event enquiry or delivery claim, ready to show. */
class InquiryDetails
{
    public function __construct(private readonly OrderText $text) {}

    /** @return array<string, mixed> */
    public function for(Inquiry $inquiry): array
    {
        $claim = $inquiry instanceof DeliveryClaim ? $inquiry : null;
        $route = $claim ? 'admin.delivery-claims.' : 'admin.event-inquiries.';
        $activities = $inquiry->activities()->orderByDesc('inquiry_activity_id')->get();
        [$messageLabel, $message] = $inquiry->message();
        $phone = $claim ? $claim->delivery_claim_phone : $inquiry->event_enquiry_phone;

        return [
            'id' => $inquiry->getKey(),
            'claim' => $claim !== null,
            'title' => $inquiry->title(),
            'name' => $inquiry->customerName(),
            'initials' => Str::upper(implode('', array_map(fn ($word) => mb_substr($word, 0, 1), array_slice(explode(' ', $inquiry->customerName()), 0, 2)))),
            'email' => $inquiry->customerEmail(),
            'phone' => $phone,
            'sentAt' => $this->time($inquiry->{$inquiry::CREATED_AT}),
            'status' => $inquiry->status(),
            'statuses' => $inquiry::statuses(),
            // The first three rows are the name, email and phone, which have their own card.
            'details' => array_slice($inquiry->details(), 3),
            'messageLabel' => $messageLabel,
            'message' => $message,
            'outcome' => $claim?->delivery_claim_outcome,
            'notes' => $this->notes($inquiry, $activities),
            'history' => $activities->map($this->line(...))->push([
                'text' => ($claim ? 'Claim' : 'Inquiry').' sent from the website', 'detail' => null, 'time' => $this->time($inquiry->{$inquiry::CREATED_AT}), 'failed' => false,
            ])->all(),
            // The first part of its permissions.
            'module' => $claim ? 'delivery-claims' : 'event-inquiries',
            'profileUrl' => $claim?->user && ! $claim->user->isStaff() && Gate::allows('customers.view') ? route('admin.customers.show', $claim->user) : null,
            'order' => $claim ? $this->order($claim) : null,
            'routes' => [
                'index' => route($route.'index'),
                'status' => route($route.'status', $inquiry),
                'notes' => route($route.'notes.store', $inquiry),
                'destroy' => route($route.'destroy', $inquiry),
                'notify' => $claim ? route($route.'notify', $inquiry) : null,
            ],
        ];
    }

    /** @return array{admin: list<array<string, mixed>>, customer: list<array<string, mixed>>} by InquiryNoteType, newest first */
    private function notes(Inquiry $inquiry, $activities): array
    {
        $route = $inquiry instanceof EventEnquiry ? 'admin.event-inquiries.notes.email' : 'admin.delivery-claims.notes.email';
        $emailed = $activities->where('inquiry_activity_type', InquiryActivityType::Emailed)->groupBy('inquiry_note_id');

        $mayEmail = Gate::allows($inquiry instanceof EventEnquiry ? 'event-inquiries.manage' : 'delivery-claims.manage');

        $rows = $inquiry->notes()->orderByDesc('inquiry_note_id')->get()->map(fn (InquiryNote $note) => [
            'type' => $note->inquiry_note_type,
            'id' => $note->getKey(),
            'body' => $note->inquiry_note_body,
            'author' => $note->inquiry_note_author,
            'fromCustomer' => $note->isFromCustomer(),
            'name' => $note->inquiry_note_author_name,
            'email' => $note->inquiry_note_author_email,
            'time' => $this->time($note->inquiry_note_created_at),
            // The newest email comes first.
            'emailed' => ($last = $emailed->get($note->getKey())?->first())
                ? 'Emailed to '.$last->inquiry_activity_recipient.' on '.$this->time($last->inquiry_activity_created_at) : null,
            'emailUrl' => ! $mayEmail || ($inquiry instanceof DeliveryClaim && $note->inquiry_note_type === InquiryNoteType::Admin) ? null : route($route, [$inquiry->getKey(), $note->getKey()]),
        ]);

        return [
            'admin' => $rows->where('type', InquiryNoteType::Admin)->values()->all(),
            'customer' => $rows->where('type', InquiryNoteType::Customer)->values()->all(),
        ];
    }

    /** @return array{text: string, detail: string|null, time: string, failed: bool} */
    private function line(InquiryActivity $activity): array
    {
        $to = $activity->inquiry_activity_recipient;
        $text = match ($activity->inquiry_activity_type) {
            InquiryActivityType::Status => "Status changed from {$activity->inquiry_activity_from->label()} to {$activity->inquiry_activity_to->label()}",
            InquiryActivityType::Reason => "Reason changed ({$activity->inquiry_activity_to->label()})",
            InquiryActivityType::Emailed => $activity->inquiry_activity_to ? "Email about the status {$activity->inquiry_activity_to->label()} sent to {$to}" : "Note emailed to {$to}",
            InquiryActivityType::EmailFailed => "Email to {$to} could not be sent",
            InquiryActivityType::StaffNotified => "{$to} was asked to act on this claim",
        };

        return [
            'text' => $text,
            'detail' => $activity->inquiry_activity_text,
            'time' => $this->time($activity->inquiry_activity_created_at).' · '.$activity->inquiry_activity_actor_name,
            'failed' => $activity->inquiry_activity_type === InquiryActivityType::EmailFailed,
        ];
    }

    /**
     * The order behind the number that the customer typed, and whether it is theirs: anyone can type any number.
     *
     * @return array{number: string, url: string|null, warning: string|null}
     */
    private function order(DeliveryClaim $claim): array
    {
        $typed = $claim->delivery_claim_order_number;
        $order = preg_match('/^\s*#?\s*(\d{1,18})\s*$/', $typed, $number) ? Order::where('order_number', (int) $number[1])->first() : null;
        $theirs = $order && (strcasecmp($order->order_email, $claim->delivery_claim_email) === 0 || ($claim->user_id !== null && $order->user_id === $claim->user_id));

        return [
            'number' => $typed,
            'url' => $order && Gate::allows('orders.view') ? route('admin.orders.show', $order) : null,
            'warning' => match (true) {
                ! $order => 'There is no order with this number.',
                ! $theirs => 'This order was placed with another email address.',
                default => null,
            },
        ];
    }

    private function time(CarbonInterface $time): string
    {
        return $this->text->local($time)->format('M j, Y g:i A');
    }
}
