<?php

namespace App\Enums;

/** Publication status of a product family or product item (PIM-owned). */
enum ProductStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Hidden = 'hidden';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** The colour of its label in the Admin Panel (.status--... in admin.css). */
    public function css(): string
    {
        return match ($this) {
            self::Draft => 'preparing',
            self::Published => 'ready',
            self::Hidden => 'completed',
        };
    }

    /** @return array<string, string> value => label */
    public static function choices(): array
    {
        return array_combine(array_column(self::cases(), 'value'), array_map(fn (self $status) => $status->label(), self::cases()));
    }
}
