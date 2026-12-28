<?php

namespace App\Services\Settings;

use App\Models\Option;
use App\Rules\RichTextMax;
use App\Services\Media\MediaSettings;
use App\Support\RichText;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * One row of the options table as a form field. What kind of field it is, and how it is checked, follows from the
 * saved value and the ending of its key, so a new option gets a fitting field without any code:
 *
 *     true, false                        switch
 *     42, 5.0                            number
 *     "text"                             text box, or a larger one for long text
 *     ["one", "two"], []                 list, one per line
 *     {"monday": {"open", "close"}}      opening hours
 *     any other array                    JSON
 *
 *     ..._email, ..._phone, ..._url      must be an email address, a phone number, a web address
 *     ..._date, ..._dates                must be dates (YYYY-MM-DD), one per line
 */
class OptionField
{
    public const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    private const MAX_LENGTH = 65000;

    /** Written in the visual editor. */
    private const RICH_TEXT = [StoreDetails::DESCRIPTION, MaintenanceMode::MESSAGE];

    /** Words in a key that are not written like normal words. */
    private const WORDS = [
        'url' => 'link', 'cta' => 'button text', 'id' => 'ID', 'api' => 'API', 'seo' => 'SEO', 'sms' => 'SMS', 'pos' => 'POS',
        'tiktok' => 'TikTok', 'youtube' => 'YouTube',
    ];

    private function __construct(
        public readonly int $id,
        public readonly string $key,
        public readonly string $type,
        public readonly mixed $value,
    ) {}

    public static function from(Option $option): self
    {
        $value = $option->option_value;
        // Always a zone and a number, so neither can be saved empty.
        if ($option->option_key === StoreSettings::TIMEZONE) {
            $value = StoreSettings::timezone();
        }
        if ($option->option_key === StoreSettings::TAX_RATE && ! is_int($value) && ! is_float($value)) {
            $value = is_numeric($value) ? (float) $value : (float) config('store.tax.rate');
        }

        // The visual editor, also while the text is short or empty.
        $type = in_array($option->option_key, self::RICH_TEXT, true) && ! is_array($value) ? 'textarea' : self::typeOf($value);

        return new self($option->getKey(), $option->option_key, $type, $value);
    }

    /** @return array<string, list<string>> group => choices, for a drop-down */
    public function choices(): array
    {
        return $this->key === StoreSettings::TIMEZONE ? StoreSettings::timezones() : [];
    }

    private static function typeOf(mixed $value): string
    {
        return match (true) {
            is_bool($value) => 'switch',
            is_int($value), is_float($value) => 'number',
            is_array($value) => match (true) {
                self::isHours($value) => 'hours',
                self::isLines($value) => 'lines',
                default => 'json',
            },
            mb_strlen((string) $value) > 200 || str_contains((string) $value, "\n") => 'textarea',
            default => 'text',
        };
    }

    /** "store_postal_code" -> "Postal code" (its card already says "Address"). */
    public function label(): string
    {
        if (isset(DeliveryRules::NUMBERS[$this->key])) {
            return DeliveryRules::NUMBERS[$this->key]['label'];
        }
        if (isset(MediaSettings::FIELDS[$this->key])) {
            return MediaSettings::FIELDS[$this->key]['label'];
        }
        if (isset(StoreSettings::FIELDS[$this->key])) {
            return StoreSettings::FIELDS[$this->key]['label'];
        }
        if (isset(MaintenanceMode::FIELDS[$this->key])) {
            return MaintenanceMode::FIELDS[$this->key]['label'];
        }
        if ($this->key === StoreDetails::DESCRIPTION) {
            return 'Store description';
        }
        $words = preg_split('/[^\pL\pN]+/u', preg_replace('/^(store|social|delivery)_(?=.)/', '', $this->key), -1, PREG_SPLIT_NO_EMPTY);

        return Str::ucfirst(implode(' ', array_map(fn ($word) => self::WORDS[strtolower($word)] ?? $word, $words))) ?: $this->key;
    }

    public function hint(): string
    {
        return match (true) {
            isset(DeliveryRules::NUMBERS[$this->key]) => DeliveryRules::NUMBERS[$this->key]['hint'],
            isset(MediaSettings::FIELDS[$this->key]) => MediaSettings::FIELDS[$this->key]['hint'],
            isset(StoreSettings::FIELDS[$this->key]) => StoreSettings::FIELDS[$this->key]['hint'],
            isset(MaintenanceMode::FIELDS[$this->key]) => MaintenanceMode::FIELDS[$this->key]['hint'],
            $this->key === StoreDetails::DESCRIPTION => 'Shows in the home page’s About section. At most '.number_format(StoreDetails::DESCRIPTION_MAX).' characters. Empty: the text that came with the website.',
            $this->key === DeliveryRules::TOWNS => 'One per line, spelled as customers should see it. All in '.config('store.delivery.state').'.',
            $this->isMap() => 'The code from Google Maps (Share, Embed a map), or its address.',
            $this->endsWith('dates') && in_array($this->type, ['lines', 'text', 'textarea'], true) => 'One date per line, as YYYY-MM-DD.',
            $this->type === 'lines' => 'One per line.',
            $this->type === 'json' => 'JSON. Keep the brackets and quotes as they are.',
            default => '',
        };
    }

    /** Larger fields take the whole width of the card. */
    public function wide(): bool
    {
        return in_array($this->control(), ['textarea', 'hours', 'json'], true) || $this->endsWith('url');
    }

    /** The kind of input to draw: switch, number, hours, json, select, textarea or text. */
    public function control(): string
    {
        if ($this->choices() !== []) {
            return 'select';
        }

        return $this->type === 'lines' || ($this->type === 'text' && $this->endsWith('dates')) ? 'textarea' : $this->type;
    }

    /** Text with simple formatting, for the visual editor (admin-editor.js). */
    public function isRichText(): bool
    {
        return $this->type === 'textarea' && in_array($this->key, self::RICH_TEXT, true);
    }

    /** The saved value as it goes in the form. */
    public function formValue(): mixed
    {
        return match ($this->type) {
            'lines' => implode("\n", $this->value),
            'json' => json_encode($this->value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION),
            'hours' => array_map(fn ($day) => ['open' => $this->value[$day]['open'] ?? '', 'close' => $this->value[$day]['close'] ?? ''], array_combine(self::DAYS, self::DAYS)),
            'number' => json_encode($this->value),
            default => $this->value,
        };
    }

    /**
     * Validation rules for this field, by its name in the form.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $name = "options.{$this->id}";

        if ($this->type === 'hours') {
            $rules = [$name => ['required', 'array:'.implode(',', self::DAYS), $this->someDayOpen(...)]];
            foreach (self::DAYS as $day) {
                $rules["{$name}.{$day}"] = ['required', 'array:open,close,closed'];
                $rules["{$name}.{$day}.closed"] = ['nullable', 'boolean'];
                $rules["{$name}.{$day}.open"] = ["exclude_if:{$name}.{$day}.closed,1", 'bail', 'required', 'date_format:H:i'];
                $rules["{$name}.{$day}.close"] = ["exclude_if:{$name}.{$day}.closed,1", 'bail', 'required', 'date_format:H:i', "after:{$name}.{$day}.open"];
            }

            return $rules;
        }

        return [$name => match ($this->type) {
            'switch' => ['required', 'boolean'],
            'number' => ['bail', 'required', 'numeric', ...$this->numberRules()],
            'json' => ['bail', 'required', 'string', 'max:'.self::MAX_LENGTH, $this->jsonList(...)],
            default => ['bail', 'nullable', 'string', 'max:'.self::MAX_LENGTH, ...$this->textRules()],
        }];
    }

    /** What the form sent, already validated, in the type the option had. */
    public function parse(mixed $input): mixed
    {
        return match ($this->type) {
            'switch' => filter_var($input, FILTER_VALIDATE_BOOL),
            'number' => is_int($this->value) && filter_var($input, FILTER_VALIDATE_INT) !== false ? (int) $input : (float) $input,
            'lines' => self::lines((string) $input),
            'json' => json_decode($input, true),
            'hours' => array_map(
                fn ($day) => isset($input[$day]['open'], $input[$day]['close']) ? ['open' => $input[$day]['open'], 'close' => $input[$day]['close']] : null,
                array_combine(self::DAYS, self::DAYS),
            ),
            // An option that never had a value keeps none until something is filled in.
            default => match (true) {
                $input === null && $this->value === null => null,
                $this->isRichText() => (string) RichText::clean(str_replace("\r\n", "\n", (string) $input)),
                default => str_replace("\r\n", "\n", (string) $input),
            },
        };
    }

    /** Whether a parsed value is not what is stored. A day that is missing and a day that is null are both closed. */
    public function differs(mixed $value): bool
    {
        return $this->type === 'hours'
            ? $value != array_replace(array_fill_keys(self::DAYS, null), $this->value)
            : $value !== $this->value;
    }

    /** @return list<mixed> */
    private function numberRules(): array
    {
        if ($this->key === StoreSettings::TAX_RATE) {
            return [function (string $attribute, mixed $value, Closure $fail) {
                if (! StoreSettings::isTaxRate($value)) {
                    $fail('Enter a rate from 0 to '.StoreSettings::MAX_TAX_RATE.' with at most four decimals. 0.0975 is 9.75%.');
                }
            }];
        }
        $limits = DeliveryRules::NUMBERS[$this->key] ?? (isset(MediaSettings::FIELDS[$this->key]['min']) ? MediaSettings::FIELDS[$this->key] + ['money' => false] : null);

        return $limits === null
            ? ['between:-999999999999,999999999999']
            : [$limits['money'] ? 'decimal:0,2' : 'integer', "between:{$limits['min']},{$limits['max']}"];
    }

    /** @return list<mixed> */
    private function textRules(): array
    {
        return match (true) {
            $this->choices() !== [] => ['required', Rule::in(array_merge(...array_values($this->choices())))],
            $this->key === DeliveryRules::TOWNS => ['required', function (string $attribute, mixed $value, Closure $fail) {
                $towns = self::lines((string) $value);
                if ($towns === [] || max(array_map(mb_strlen(...), $towns)) > 100) {
                    $fail('Enter at least one town, one per line.');
                } elseif (count(array_unique(array_map(mb_strtolower(...), $towns))) < count($towns)) {
                    $fail('A town is on the list twice.');
                }
            }],
            $this->key === StoreDetails::DESCRIPTION => [new RichTextMax(StoreDetails::DESCRIPTION_MAX)],
            $this->key === MaintenanceMode::MESSAGE => [new RichTextMax(MaintenanceMode::FIELDS[$this->key]['max'])],
            isset(MaintenanceMode::FIELDS[$this->key]['max']) => ['max:'.MaintenanceMode::FIELDS[$this->key]['max']],
            $this->isMap() => [function (string $attribute, mixed $value, Closure $fail) {
                if (StoreDetails::mapEmbedUrl($value) === '') {
                    $fail('Paste the embed code from Google Maps, or its https address.');
                }
            }],
            $this->endsWith('email') => ['email', 'max:255'],
            $this->endsWith('url'), str_starts_with($this->key, 'social_') => ['url:http,https', 'max:2048'],
            $this->endsWith('phone') => ['regex:/^\+?[\d\s().-]{7,25}$/'],
            $this->endsWith('dates'), $this->endsWith('date') => [function (string $attribute, mixed $value, Closure $fail) {
                foreach (self::lines($value) as $line) {
                    if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $line, $d) || ! checkdate((int) $d[2], (int) $d[3], (int) $d[1])) {
                        $fail('“'.Str::limit($line, 30).'” is not a date. Write it as YYYY-MM-DD, for example 2026-12-25.');

                        return;
                    }
                }
            }],
            default => [],
        };
    }

    private function jsonList(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array(json_decode($value, true))) {
            $fail('This is not valid JSON. Check the brackets, quotes and commas.');
        }
    }

    /** With every day closed, StoreHours would fall back to the hours in config/store.php. */
    private function someDayOpen(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_array($value) && collect(self::DAYS)->every(fn ($day) => (bool) ($value[$day]['closed'] ?? false))) {
            $fail('Keep at least one day open. Use the holiday dates for days the store is closed.');
        }
    }

    private function isMap(): bool
    {
        return $this->endsWith('map_embed_url');
    }

    private function endsWith(string $ending): bool
    {
        return $this->key === $ending || str_ends_with($this->key, '_'.$ending);
    }

    /** @return list<string> */
    private static function lines(string $text): array
    {
        return array_values(array_filter(array_map(trim(...), preg_split('/\R/', $text)), fn ($line) => $line !== ''));
    }

    private static function isLines(array $value): bool
    {
        return array_is_list($value) && collect($value)->every(fn ($v) => is_string($v) && trim($v) === $v && $v !== '' && ! preg_match('/\R/', $v));
    }

    /** Days by their full name, each {"open": "09:00", "close": "21:00"} or null (closed). */
    private static function isHours(array $value): bool
    {
        $isTime = fn ($time) => is_string($time) && preg_match('/^\d{2}:\d{2}$/', $time);

        return $value !== [] && array_diff(array_keys($value), self::DAYS) === []
            && collect($value)->every(fn ($v) => $v === null || (is_array($v) && count($v) === 2 && $isTime($v['open'] ?? null) && $isTime($v['close'] ?? null)));
    }
}
