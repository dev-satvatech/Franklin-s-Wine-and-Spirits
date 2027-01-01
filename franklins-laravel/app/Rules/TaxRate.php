<?php

namespace App\Rules;

use App\Services\Settings\StoreSettings;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A sales tax rate as a fraction, of the store or of a department. */
class TaxRate implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! StoreSettings::isTaxRate($value)) {
            $fail('Enter a rate from 0 to '.StoreSettings::MAX_TAX_RATE.' with at most four decimals. 0.0975 is 9.75%.');
        }
    }
}
