<?php

namespace App\Http\Requests\Frontend;

use App\Models\EventEnquiry;
use App\Services\Settings\StoreDetails;
use App\Services\Settings\StoreSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Checks the Weddings, Parties & Events form on the server. party.js checks the same things in the browser
 * first, with the same messages, but only this check counts.
 */
class EventEnquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** The hidden "website" field is invisible to people; only spam bots fill it in. */
    public function isSpam(): bool
    {
        return $this->filled('website');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower($this->input('email'))]);
        }
        // 10-digit US numbers become "(615) 555-0100"; anything else stays as typed and fails the rule.
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => StoreDetails::displayPhone($this->input('phone'))]);
        }
    }

    public function rules(): array
    {
        if ($this->isSpam()) {
            return [];
        }

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\(\d{3}\) \d{3}-\d{4}$/D'],
            'contact_by' => ['required', Rule::in(EventEnquiry::CONTACT_BY)],
            'event_type' => ['required', Rule::in(EventEnquiry::TYPES)],
            'event_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now(StoreSettings::timezone())->toDateString()],
            'guests' => ['required', 'integer', 'between:1,'.EventEnquiry::MAX_GUESTS],
            'event_hours' => ['nullable', Rule::in(EventEnquiry::HOURS)],
            'venue' => ['nullable', 'string', 'max:255'],
            'drinks' => ['nullable', 'array'],
            'drinks.*' => ['distinct', Rule::in(EventEnquiry::DRINKS)],
            'budget' => ['nullable', Rule::in(EventEnquiry::BUDGETS)],
            'fulfilment' => ['required', Rule::in(EventEnquiry::FULFILMENT)],
            'details' => ['nullable', 'string', 'max:2000'],
            'age_confirm' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'Enter your first name.',
            'last_name.required' => 'Enter your last name.',
            'email.*' => 'Enter an email address like name@example.com.',
            'phone.*' => 'Enter a 10-digit phone number.',
            'contact_by.*' => 'Choose the best way to reach you.',
            'event_type.*' => 'Choose the type of event.',
            'event_date.*' => 'Enter the event date (today or later).',
            'guests.*' => 'Enter the number of guests (1 to '.number_format(EventEnquiry::MAX_GUESTS).').',
            'event_hours.*' => 'Choose how long the event is from the list.',
            'drinks.*' => 'Choose drinks from the list.',
            'budget.*' => 'Choose a budget from the list.',
            'fulfilment.*' => 'Choose pickup, delivery or not sure.',
            'details.max' => 'Keep "Anything else?" under 2,000 characters.',
            'age_confirm.accepted' => 'Confirm that you are 21 or older.',
        ];
    }

    /** @return array<string, mixed> the columns of the new EventEnquiry */
    public function enquiryData(): array
    {
        $data = $this->validated();

        return [
            'event_enquiry_first_name' => $data['first_name'],
            'event_enquiry_last_name' => $data['last_name'],
            'event_enquiry_email' => $data['email'],
            'event_enquiry_phone' => $data['phone'],
            'event_enquiry_contact_by' => $data['contact_by'],
            'event_enquiry_type' => $data['event_type'],
            'event_enquiry_date' => $data['event_date'],
            'event_enquiry_guests' => (int) $data['guests'],
            'event_enquiry_hours' => $data['event_hours'] ?? null,
            'event_enquiry_venue' => $data['venue'] ?? null,
            'event_enquiry_drinks' => array_values($data['drinks'] ?? []),
            'event_enquiry_budget' => $data['budget'] ?? null,
            'event_enquiry_fulfilment' => $data['fulfilment'],
            'event_enquiry_details' => $data['details'] ?? null,
            'event_enquiry_age_confirmed_at' => now(),
        ];
    }
}
