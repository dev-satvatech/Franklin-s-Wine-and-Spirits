<?php

namespace App\Support;

/** An average star rating and how many reviews it comes from, ready to show. */
final readonly class Rating
{
    public function __construct(public float $average, public int $count) {}

    /** Null when there are no reviews: nothing is shown rather than zero stars. */
    public static function from(int|string|null $count, int|float|string|null $average): ?self
    {
        return (int) $count > 0 ? new self(round((float) $average, 1), (int) $count) : null;
    }

    public function text(): string
    {
        return number_format($this->average, 1);
    }

    public function countText(): string
    {
        return number_format($this->count).' '.($this->count === 1 ? 'review' : 'reviews');
    }
}
