<?php

namespace App\Rules;

use App\Services\Settings\StoreSettings;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A sales tax rate in percent (9.75), of the store or of a department. */
class TaxRate implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! StoreSettings::isTaxRate($value)) {
            $fail('Enter the rate in percent, such as 9.75 for 9.75%. Use 0 for no tax, or a number from '.StoreSettings::MIN_TAX_RATE.' to '.StoreSettings::MAX_TAX_RATE.' with at most two decimals.');
        }
    }
}
