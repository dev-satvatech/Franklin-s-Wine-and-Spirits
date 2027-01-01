<?php

namespace App\Services\DoorDash;

use App\Enums\DeliveryStatus;

/** What news from DoorDash did to a delivery. */
final class DeliveryUpdate
{
    public function __construct(
        public readonly DeliveryStatus $from,
        public readonly DeliveryStatus $to,
        /** For the log. */
        public readonly string $message,
        public readonly bool $repeated = false,
    ) {}

    public function moved(): bool
    {
        return $this->from !== $this->to;
    }
}
