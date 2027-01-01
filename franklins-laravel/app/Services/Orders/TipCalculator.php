<?php

namespace App\Services\Orders;

use App\Services\Settings\StoreSettings;
use App\Support\Money;

/**
 * The tip a customer can add at checkout (D117). A percentage counts on the item subtotal, before promo codes, delivery and tax, so
 * it is the same for pickup and delivery. A tip is never taxed. The choices are in config/store.php ('tip'); the switch is on the
 * Store Settings card (StoreSettings::TIPS). Amounts in cents.
 */
class TipCalculator
{
    public const NONE = 'none';

    public const CUSTOM = 'custom';

    public function __construct(private readonly StoreSettings $settings) {}

    public function enabled(): bool
    {
        return $this->settings->tipsEnabled();
    }

    /** @return list<int> */
    public function percents(): array
    {
        return array_map(intval(...), (array) config('store.tip.percents'));
    }

    /** What is chosen when the checkout page opens. */
    public function defaultChoice(): string
    {
        return (string) config('store.tip.default');
    }

    /** @return list<string> every value the form's "tip" can have */
    public function choices(): array
    {
        return [self::NONE, ...array_map(strval(...), $this->percents()), self::CUSTOM];
    }

    /** @return array<int, int> percentage => tip */
    public function amounts(int $subtotalCents): array
    {
        $percents = $this->percents();

        return array_combine($percents, array_map(fn (int $percent) => self::share($subtotalCents, $percent), $percents));
    }

    /** The tip for a choice; 0 for none, for an unknown choice, for a custom amount that can't be used and while tips are off. */
    public function cents(int $subtotalCents, ?string $choice, mixed $custom = null): int
    {
        return match (true) {
            ! $this->enabled() => 0,
            $choice === self::CUSTOM => $this->customCents($custom) ?? 0,
            default => $this->amounts($subtotalCents)[(int) $choice] ?? 0,
        };
    }

    /** "12.50", "$12.50" or "1,000" as typed => cents; null when it is not an amount from $0.01 to the limit. order.js reads it the same way. */
    public function customCents(mixed $typed): ?int
    {
        $amount = is_string($typed) || is_int($typed) || is_float($typed) ? preg_replace('/[\s,$]/', '', (string) $typed) : '';
        if (strlen($amount) > 12 || ! preg_match('/^(\d+(\.\d{1,2})?|\.\d{1,2})$/', $amount)) {
            return null;
        }
        $cents = Money::toCents($amount);

        return $cents > 0 && $cents <= $this->maxCents() ? $cents : null;
    }

    public function maxCents(): int
    {
        return Money::toCents(config('store.tip.max'));
    }

    public function customMessage(): string
    {
        return 'Enter a tip from $0.01 to '.Money::format($this->maxCents()).', or choose No tip.';
    }

    /** "Tip (10%)", or "Tip" for a custom amount and when staff changed the items, so that the tip is no longer that share of them. */
    public static function label(int $tipCents, ?int $percent, int $subtotalCents): string
    {
        return $percent !== null && self::share($subtotalCents, $percent) === $tipCents ? "Tip ({$percent}%)" : 'Tip';
    }

    /** Rounded half up to the cent, in whole numbers. */
    private static function share(int $cents, int $percent): int
    {
        return intdiv($cents * $percent + 50, 100);
    }
}
