<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * One setting in the options table. Use App\Services\Settings\OptionService rather than this
 * model directly, so caching (when APP_FEATURE_CACHE is on) stays correct.
 */
#[Fillable(['option_key', 'option_value'])]
class Option extends Model
{
    protected $primaryKey = 'option_id';

    const CREATED_AT = 'option_created_at';

    const UPDATED_AT = 'option_updated_at';

    /**
     * Values are saved JSON-encoded so their type survives: "abc", 42, 1.5, true, null, arrays.
     * A value typed into the database by hand that isn't valid JSON is returned as plain text.
     */
    protected function optionValue(): Attribute
    {
        return Attribute::make(
            get: function (?string $raw) {
                if ($raw === null) {
                    return null;
                }

                $decoded = json_decode($raw, true);

                return json_last_error() === JSON_ERROR_NONE ? $decoded : $raw;
            },
            set: fn (mixed $value) => $value === null
                ? null
                : json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR),
        );
    }
}
