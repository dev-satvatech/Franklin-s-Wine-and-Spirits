<?php

namespace App\Services\DoorDash;

use RuntimeException;

/** Something DoorDash refused, or that can't be asked now. The message is written for staff and never has a secret in it. */
class DoorDashException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $httpStatus = null,
        /** No answer, or one that says nothing: DoorDash may have done it all the same. */
        public readonly bool $uncertain = false,
    ) {
        parent::__construct($message);
    }
}
