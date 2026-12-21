<?php

namespace App\Http\Requests\Frontend;

use App\Services\Orders\FulfilmentSlots;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Checks the checkout form on the server: contact details, pickup or delivery (town, ZIP, a real time
 * slot), age 21+ and ID confirmation, and cash-on-delivery payment. order.js checks the same things in the
 * browser first, with the same messages, but only this check counts.
 */
class CheckoutRequest extends FormRequest
{
    public const MINIMUM_AGE = 21;

    private ?CarbonImmutable $scheduledFor = null;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $trim = fn ($key) => is_string($this->input($key)) ? trim($this->input($key)) : $this->input($key);
        $this->merge([
            'first_name' => $trim('first_name'),
            'last_name' => $trim('last_name'),
            'email' => mb_strtolower((string) $trim('email')),
            'phone' => $trim('phone'),
            'street' => $trim('street'),
            'zip' => $trim('zip'),
        ]);
    }

    public function rules(): array
    {
        $delivery = $this->input('mode') === 'delivery';
        $mode = $delivery ? 'delivery' : 'pickup';

        return [
            'signature' => ['required', 'string', 'size:64'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'mode' => ['required', Rule::in(['pickup', 'delivery'])],
            'street' => [$delivery ? 'required' : 'nullable', 'string', 'max:255'],
            'apt' => ['nullable', 'string', 'max:255'],
            'city' => [$delivery ? 'required' : 'nullable', 'string', Rule::in(config('store.delivery.towns'))],
            'zip' => [$delivery ? 'required' : 'nullable', 'regex:/^\d{5}$/'],
            'instructions' => ['nullable', 'string', 'max:500'],
            "{$mode}_when" => ['required', Rule::in(['asap', 'later'])],
            "{$mode}_day" => ['nullable', 'string', 'max:10'],
            "{$mode}_time" => ['nullable', 'string', 'max:5'],
            'dob_month' => ['required', 'digits_between:1,2'],
            'dob_day' => ['required', 'digits_between:1,2'],
            'dob_year' => ['required', 'digits:4'],
            'id_confirm' => ['accepted'],
            // Cash on delivery only (D048): "pay at pickup" or "pay the driver".
            'payment' => ['required', Rule::in(['cod'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'Enter your first name.',
            'last_name.required' => 'Enter your last name.',
            'email.*' => 'Enter an email address like name@example.com.',
            'phone.*' => 'Enter a 10-digit phone number.',
            'street.required' => 'Enter the street address.',
            'city.*' => 'Choose Lebanon, Mount Juliet or Gallatin.',
            'zip.*' => 'Enter a 5-digit ZIP code.',
            'dob_month.*' => 'Enter your date of birth as MM, DD and YYYY.',
            'dob_day.*' => 'Enter your date of birth as MM, DD and YYYY.',
            'dob_year.*' => 'Enter your date of birth as MM, DD and YYYY.',
            'id_confirm.accepted' => 'Confirm that you are 21 or older and will show ID.',
            'payment.*' => 'Choose how you will pay.',
            'signature.*' => 'Your cart changed. Please check your order again.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $errors = $validator->errors();

            if (! $errors->has('phone') && strlen($this->phoneDigits()) !== 10) {
                $errors->add('phone', 'Enter a 10-digit phone number.');
            }

            if (! $errors->hasAny(['dob_month', 'dob_day', 'dob_year'])) {
                [$y, $m, $d] = [(int) $this->input('dob_year'), (int) $this->input('dob_month'), (int) $this->input('dob_day')];
                if ($y < 1900 || ! checkdate($m, $d, $y)) {
                    $errors->add('dob_month', 'Enter your date of birth as MM, DD and YYYY.');
                } elseif (CarbonImmutable::create($y, $m, $d)->age < self::MINIMUM_AGE) {
                    $errors->add('dob_month', 'You must be 21 or older to order.');
                }
            }

            $mode = $this->input('mode') === 'delivery' ? 'delivery' : 'pickup';
            if ($this->input("{$mode}_when") === 'later') {
                $this->scheduledFor = app(FulfilmentSlots::class)->resolve($mode, $this->input("{$mode}_day"), $this->input("{$mode}_time"));
                if ($this->scheduledFor === null) {
                    $errors->add("{$mode}_time", 'Choose a day and time from the list.');
                }
            }
        }];
    }

    /** The data OrderPlacer needs. The date of birth is checked but not kept (D021). */
    public function orderData(): array
    {
        $delivery = $this->input('mode') === 'delivery';

        return [
            'mode' => $delivery ? 'delivery' : 'pickup',
            'signature' => (string) $this->input('signature'),
            'first_name' => (string) $this->input('first_name'),
            'last_name' => (string) $this->input('last_name'),
            'email' => (string) $this->input('email'),
            'phone' => $this->formattedPhone(),
            'scheduled_for' => $this->scheduledFor?->utc(),
            'notes' => $this->filled('notes') ? (string) $this->input('notes') : null,
            'address' => $delivery ? [
                'line_1' => (string) $this->input('street'),
                'line_2' => $this->filled('apt') ? (string) $this->input('apt') : null,
                'city' => (string) $this->input('city'),
                'postal_code' => (string) $this->input('zip'),
                'instructions' => $this->filled('instructions') ? (string) $this->input('instructions') : null,
            ] : null,
        ];
    }

    /** US numbers: 10 digits, with or without a leading 1. */
    private function phoneDigits(): string
    {
        $digits = preg_replace('/\D/', '', (string) $this->input('phone'));

        return strlen($digits) === 11 && str_starts_with($digits, '1') ? substr($digits, 1) : $digits;
    }

    private function formattedPhone(): string
    {
        $d = $this->phoneDigits();

        return sprintf('(%s) %s-%s', substr($d, 0, 3), substr($d, 3, 3), substr($d, 6));
    }
}
