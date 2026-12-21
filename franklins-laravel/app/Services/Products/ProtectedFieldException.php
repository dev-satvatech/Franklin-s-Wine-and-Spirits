<?php

namespace App\Services\Products;

use InvalidArgumentException;

/** Thrown when someone tries to change a field that is not website content (for example price or stock). */
class ProtectedFieldException extends InvalidArgumentException
{
    /** @param  list<string>  $fields */
    public static function for(array $fields): self
    {
        return new self('These fields are not website content and cannot be changed here: '.implode(', ', $fields)
            .'. Price, stock, active status and barcodes come from BottlePOS.');
    }
}
