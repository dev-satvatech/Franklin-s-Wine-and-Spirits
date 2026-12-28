<?php

namespace App\Rules;

use App\Support\RichText;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** The longest text the visual editor may send. Only what is read counts, not the formatting. */
class RichTextMax implements ValidationRule
{
    public function __construct(private readonly int $max) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && mb_strlen(RichText::plain($value)) > $this->max) {
            $fail('This is too long. Use at most '.number_format($this->max).' characters.');
        }
    }
}
