<?php

namespace App\Enums;

/**
 * Whether shoppers see a review. Three stars and more are published at once; fewer wait until an admin approves them
 * (ProductReviews::statusFor). An admin can disable any review, which hides it.
 */
enum ReviewStatus: string
{
    case Pending = 'pending';
    case Published = 'published';
    case Hidden = 'hidden';

    /** As the Admin Panel names it. */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Needs approval',
            self::Published => 'Published',
            self::Hidden => 'Disabled',
        };
    }

    /** The colour of its label in the Admin Panel (.status--... in admin.css). */
    public function css(): string
    {
        return match ($this) {
            self::Pending => 'preparing',
            self::Published => 'ready',
            self::Hidden => 'cancelled',
        };
    }

    /** @return array<string, string> value => label */
    public static function choices(): array
    {
        return array_combine(array_column(self::cases(), 'value'), array_map(fn (self $status) => $status->label(), self::cases()));
    }
}
