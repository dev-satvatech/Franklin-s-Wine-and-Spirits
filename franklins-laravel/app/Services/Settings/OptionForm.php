<?php

namespace App\Services\Settings;

use App\Models\Option;
use App\Models\User;
use App\Services\Emails\MailSettings;
use App\Services\Events\EventSettings;
use App\Services\Sms\SmsSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Every option in the options table, as cards of fields for the Settings, Hours & delivery and Storeback Setting pages. Nothing here
 * lists single options: a new one shows up by itself, in the first group below that fits its key, or with the others that share its
 * first word ("loyalty_points", "loyalty_name" -> "Loyalty").
 */
class OptionForm
{
    /** The group with a page of its own, Hours & delivery. */
    public const HOURS = 'Hours and holidays';

    /** The group whose card also explains how tax is worked out. */
    public const STORE = 'Store Settings';

    /** The groups on Storeback's Setting page. */
    public const STOREBACK = [self::STORE, 'Delivery rules', 'Media Management'];

    /** The group whose card also has the store image. */
    public const DETAILS = 'Store details';

    private const GROUPS = [
        'Social links' => '/^social_/',
        self::HOURS => '/_(hours|holidays?|holiday_dates?)$/',
        'Delivery rules' => '/^delivery_/',
        'Links and map' => '/^store_.*_url$/',
        'Address' => '/^store_(address|city|state|postal|country)/',
        self::STORE => '/^store_(tax_rate|timezone|tips_enabled)$/',
        self::DETAILS => '/^store_/',
        'Media Management' => '/^media_/',
        'Maintenance Mode' => '/^maintenance_/',
    ];

    /** The order of the cards; groups named after a first word come after these. */
    private const ORDER = [self::DETAILS, self::STORE, 'Address', 'Delivery rules', 'Media Management', 'Links and map', 'Social links', 'Maintenance Mode'];

    private const OTHER = 'Other settings';

    public function __construct(private readonly OptionService $options) {}

    /** The permission of the page an option is on. */
    public static function permission(string $key): string
    {
        $group = collect(self::GROUPS)->search(fn (string $pattern) => preg_match($pattern, $key) === 1);

        return match (true) {
            $group === self::HOURS => 'storefront.hours',
            in_array($group, self::STOREBACK, true) => 'storeback.settings',
            default => 'storefront.settings',
        };
    }

    /** @return Collection<string, Collection<int, OptionField>> group title => fields */
    public function groups(): Collection
    {
        $fields = $this->fields();
        $firstWords = $fields->countBy(fn (OptionField $f) => Str::before($f->key, '_'));

        return $fields
            ->groupBy(function (OptionField $f) use ($firstWords) {
                foreach (self::GROUPS as $title => $pattern) {
                    if (preg_match($pattern, $f->key)) {
                        return $title;
                    }
                }
                $word = Str::before($f->key, '_');

                return $word !== '' && $firstWords[$word] > 1 ? Str::ucfirst($word) : self::OTHER;
            })
            ->sortKeysUsing(fn ($a, $b) => $this->position($a) <=> $this->position($b) ?: strcasecmp($a, $b));
    }

    /**
     * @param  list<int>|null  $ids  only these options
     * @return Collection<int, OptionField> by option id
     */
    public function fields(?array $ids = null): Collection
    {
        return Option::whereNotIn('option_key', [...CacheSettings::KEYS, ...LogCleanup::KEYS, ...EventSettings::KEYS, ...MailSettings::KEYS, ...StoreSettings::EMAILS, ...TrackingCodes::KEYS, Option::SITE_IMAGES])
            ->where('option_key', '!=', SmsSettings::PROVIDER)
            ->whereNot(fn ($query) => $query->whereLike('option_key', SmsSettings::DETAILS.'%')) // encrypted, with a card of their own
            ->when($ids !== null, fn ($query) => $query->whereKey($ids))
            ->orderBy('option_id')
            ->get()
            ->mapWithKeys(fn (Option $option) => [$option->getKey() => OptionField::from($option)]);
    }

    /**
     * Saves the values that are different from what is stored.
     *
     * @param  Collection<int, OptionField>  $fields
     * @param  array<int, mixed>  $input  validated values by option id
     * @return int how many options changed
     */
    public function save(Collection $fields, array $input, User $staff): int
    {
        $changed = [];
        foreach ($fields as $id => $field) {
            $value = $field->parse($input[$id] ?? null);
            if ($field->differs($value)) {
                $changed[$field->key] = $value;
            }
        }

        if ($changed !== []) {
            $this->options->updateMany($changed);
            Log::info('Settings changed', ['options' => array_keys($changed), 'staff' => $staff->getKey()]);
        }

        return count($changed);
    }

    private function position(string $title): int
    {
        $position = array_search($title, self::ORDER, true);

        return match (true) {
            $position !== false => $position,
            $title === self::OTHER => PHP_INT_MAX,
            default => count(self::ORDER),
        };
    }
}
