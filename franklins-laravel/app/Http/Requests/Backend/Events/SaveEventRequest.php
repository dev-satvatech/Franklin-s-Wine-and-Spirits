<?php

namespace App\Http\Requests\Backend\Events;

use App\Enums\StoreEventStatus;
use App\Enums\StoreEventType;
use App\Http\Requests\Backend\Catalog\CatalogRequest;
use App\Models\StoreEvent;
use App\Services\Products\ProductContentRules;
use App\Services\Settings\StoreSettings;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;

/** An event's form. Times are typed in the store's time zone. */
class SaveEventRequest extends CatalogRequest
{
    private const TIME = 'Y-m-d\TH:i';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'store_event_title' => ['required', 'string', 'max:255'],
            // Empty on a new event: made from the title and the date.
            'store_event_slug' => [$this->isMethod('POST') ? 'nullable' : 'required', 'string', 'max:150', 'regex:'.ProductContentRules::SLUG_PATTERN,
                Rule::unique('store_events', 'store_event_slug')->ignore($this->route('event'))],
            'store_event_type' => ['required', Rule::enum(StoreEventType::class)],
            // The switch. Cancelling and bringing back are actions of their own, so this form never changes a cancelled event's status.
            'store_event_status' => [Rule::excludeIf((bool) $this->route('event')?->isCancelled()), 'required', Rule::in([StoreEventStatus::Draft->value, StoreEventStatus::Published->value])],
            'store_event_summary' => ['nullable', 'string', 'max:300'],
            'store_event_description' => ['nullable', 'string', 'max:20000'],
            'store_event_starts_at' => ['required', 'date_format:'.self::TIME, 'after_or_equal:2020-01-01', 'before:2100-01-01'],
            'store_event_ends_at' => ['required', 'date_format:'.self::TIME, 'after:store_event_starts_at', 'before:2100-01-01'],
            'store_event_location' => ['required', 'string', 'max:255'],
            'store_event_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999.99'],
            'store_event_rsvp_enabled' => ['required', 'boolean'],
            'store_event_capacity' => ['nullable', 'integer', 'min:1', 'max:'.StoreEvent::MAX_SEATS],
            'store_event_rsvp_max_guests' => ['nullable', 'integer', 'min:1', 'max:'.StoreEvent::MAX_SEATS, ...($this->filled('store_event_capacity') ? ['lte:store_event_capacity'] : [])],
            'copy_of' => ['sometimes', 'nullable', 'integer'],
        ];
    }

    /** The fields as the table stores them: times in UTC. @return array<string, mixed> */
    public function fields(): array
    {
        $fields = $this->safe()->except('copy_of');
        foreach (['store_event_starts_at', 'store_event_ends_at'] as $time) {
            $fields[$time] = ($fields[$time] ?? null) === null ? null : CarbonImmutable::createFromFormat('!'.self::TIME, $fields[$time], StoreSettings::timezone())->utc();
        }

        return $fields;
    }

    /** The event this new one was copied from, for its image. */
    public function copyOf(): ?StoreEvent
    {
        return $this->filled('copy_of') ? StoreEvent::query()->find($this->integer('copy_of')) : null;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return array_map(fn (string $name) => str_replace('store event ', '', $name), parent::attributes());
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'store_event_slug.unique' => 'Another event already has this address.',
            'store_event_starts_at.*' => 'Enter the day and time it starts.',
            'store_event_ends_at.after' => 'The end must be after the start.',
            'store_event_ends_at.*' => 'Enter the day and time it ends.',
            'store_event_location.required' => 'Enter the event location.',
            'store_event_price.*' => 'Enter an amount such as 15 or 15.50, 0 for free, or leave it empty.',
            'store_event_capacity.*' => 'Enter a number from 1 to 10,000, or leave it empty for no limit.',
            'store_event_rsvp_max_guests.lte' => 'This can’t be more than the Event Seats Count.',
            'store_event_rsvp_max_guests.*' => 'Enter a number from 1 to 10,000, or leave it empty.',
        ] + parent::messages();
    }
}
