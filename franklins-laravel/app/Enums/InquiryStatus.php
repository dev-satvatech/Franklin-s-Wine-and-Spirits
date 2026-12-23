<?php

namespace App\Enums;

/**
 * Status of an event enquiry or a delivery claim. Which ones each of them can have is in EventEnquiry::STATUSES and
 * DeliveryClaim::STATUSES. Staff may move from any status to any other.
 */
enum InquiryStatus: string
{
    case Pending = 'pending';
    case OnHold = 'on_hold';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Resolved = 'resolved';
    case Rejected = 'rejected';
    case Spam = 'spam';

    public function label(): string
    {
        return match ($this) {
            self::OnHold => 'On hold',
            default => ucfirst($this->value),
        };
    }

    /** The button that sets it. */
    public function action(): string
    {
        return match ($this) {
            self::OnHold => 'Hold',
            self::Completed => 'Complete',
            self::Resolved => 'Resolve',
            self::Rejected => 'Reject',
            default => $this->label(),
        };
    }

    /** The status as the customer reads it. */
    public function customerLabel(): string
    {
        return $this === self::Spam ? 'Closed' : $this->label();
    }

    /** The colour of its label in the Admin Panel (.status--... in admin.css). */
    public function css(): string
    {
        return match ($this) {
            self::Pending => 'new',
            self::OnHold => 'preparing',
            self::Confirmed => 'delivery',
            self::Completed, self::Resolved => 'ready',
            self::Rejected => 'cancelled',
            self::Spam => 'completed',
        };
    }

    /** Resolving or rejecting a claim needs a reason, which the customer reads. */
    public function needsReason(): bool
    {
        return $this === self::Resolved || $this === self::Rejected;
    }

    /** @return list<string> starting points for that reason, to change before saving */
    public function suggestedReasons(): array
    {
        return match ($this) {
            self::Resolved => [
                'We are sending you a replacement.',
                'We refunded you for this order.',
                'We found your order and it has now been delivered.',
                'We agreed on a solution with you by phone.',
            ],
            self::Rejected => [
                'We could not find an order with this number.',
                'We need more information, and we could not reach you.',
                'Our records show that this order was delivered.',
                'This claim is a copy of another claim you sent.',
            ],
            default => [],
        };
    }
}
