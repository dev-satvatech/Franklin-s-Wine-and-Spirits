<?php

namespace App\Http\Requests\Frontend;

use App\Enums\AddressType;
use App\Models\UserAddress;
use App\Services\Orders\DeliveryArea;
use App\Services\Orders\FulfilmentSlots;
use App\Services\Orders\TipCalculator;
use App\Services\Settings\DeliveryRules;
use App\Services\Settings\StoreSettings;
use App\Support\UsPhone;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Checks the checkout form on the server: contact details, pickup or delivery (town, ZIP, a real time
 * slot), age 21+ and ID confirmation, the tip and cash-on-delivery payment. order.js checks the same things in the
 * browser first, with the same messages, but only this check counts.
 *
 * address_id: a signed-in customer's saved shipping address, or "new" (the default) for the typed one. The saved
 * address is read from the customer's own account, so whatever else the form sends for it is ignored.
 */
class CheckoutRequest extends FormRequest
{
    public const MINIMUM_AGE = 21;

    private ?CarbonImmutable $scheduledFor = null;

    private ?CarbonImmutable $dateOfBirth = null;

    private ?UserAddress $savedAddress = null;

    private bool $usesSavedAddress = false;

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

        $choice = $this->input('address_id');
        $this->usesSavedAddress = $this->user() !== null && $this->input('mode') === 'delivery' && ! in_array($choice, [null, '', 'new'], true);
        if ($this->usesSavedAddress) {
            $this->savedAddress = is_string($choice) && ctype_digit($choice)
                ? $this->user()->addresses()->where('user_address_type', AddressType::Shipping)->whereKey($choice)->first()
                : null;
        }
    }

    public function rules(): array
    {
        $delivery = $this->input('mode') === 'delivery';
        $mode = $delivery ? 'delivery' : 'pickup';
        $typed = $delivery && ! $this->usesSavedAddress;
        $tips = app(TipCalculator::class);

        return [
            'signature' => ['required', 'string', 'size:64'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'mode' => ['required', Rule::in(['pickup', 'delivery'])],
            'street' => [$typed ? 'required' : 'nullable', 'string', 'max:255'],
            'apt' => ['nullable', 'string', 'max:255'],
            'city' => $typed ? ['required', 'string', Rule::in(app(DeliveryRules::class)->towns())] : ['nullable'],
            'zip' => $typed ? ['required', 'regex:/^\d{5}$/'] : ['nullable'],
            'save_address' => ['nullable', 'boolean'],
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
            // While tips are off, OrderPlacer leaves these out. Without a choice there is no tip.
            'tip' => $tips->enabled() ? ['nullable', 'string', Rule::in($tips->choices())] : ['exclude'],
            'tip_custom' => $tips->enabled() && $this->input('tip') === TipCalculator::CUSTOM
                ? ['bail', 'required', fn (string $attribute, mixed $value, Closure $fail) => $tips->customCents($value) === null ? $fail($tips->customMessage()) : null]
                : ['exclude'],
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
            'city.*' => 'Choose '.app(DeliveryRules::class)->townList('or').'.',
            'zip.*' => 'Enter a 5-digit ZIP code.',
            'dob_month.*' => 'Enter your date of birth as MM, DD and YYYY.',
            'dob_day.*' => 'Enter your date of birth as MM, DD and YYYY.',
            'dob_year.*' => 'Enter your date of birth as MM, DD and YYYY.',
            'id_confirm.accepted' => 'Confirm that you are 21 or older and will show ID.',
            'payment.*' => 'Choose how you will pay.',
            'tip.*' => 'Choose a tip, or No tip.',
            'tip_custom.required' => app(TipCalculator::class)->customMessage(),
            'signature.*' => 'Your cart changed. Please check your order again.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $errors = $validator->errors();

            if (! $errors->has('phone') && ! UsPhone::isValid($this->input('phone'))) {
                $errors->add('phone', 'Enter a 10-digit phone number.');
            }

            if (! $errors->hasAny(['dob_month', 'dob_day', 'dob_year'])) {
                [$y, $m, $d] = [(int) $this->input('dob_year'), (int) $this->input('dob_month'), (int) $this->input('dob_day')];
                if ($y < 1900 || ! checkdate($m, $d, $y)) {
                    $errors->add('dob_month', 'Enter your date of birth as MM, DD and YYYY.');
                } elseif (CarbonImmutable::create($y, $m, $d, timezone: StoreSettings::timezone())->age < self::MINIMUM_AGE) {
                    $errors->add('dob_month', 'You must be 21 or older to order.');
                } else {
                    $this->dateOfBirth = CarbonImmutable::create($y, $m, $d);
                }
            }

            if ($this->usesSavedAddress) {
                if ($this->savedAddress === null) {
                    $errors->add('address_id', 'Choose a delivery address.');
                } elseif (app(DeliveryArea::class)->town($this->savedAddress) === null) {
                    $errors->add('address_id', 'We don\'t deliver to that address. Choose another one.');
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

    /** The data OrderPlacer needs. The date of birth goes to a guest's new account, never on the order (D021). */
    public function orderData(): array
    {
        $delivery = $this->input('mode') === 'delivery';

        return [
            'mode' => $delivery ? 'delivery' : 'pickup',
            'signature' => (string) $this->input('signature'),
            'first_name' => (string) $this->input('first_name'),
            'last_name' => (string) $this->input('last_name'),
            'email' => (string) $this->input('email'),
            'phone' => UsPhone::format((string) $this->input('phone')),
            'dob' => $this->dateOfBirth,
            'save_address' => $delivery && ! $this->usesSavedAddress && $this->boolean('save_address'),
            'scheduled_for' => $this->scheduledFor?->utc(),
            'tip' => $this->validated('tip'),
            'tip_custom' => $this->validated('tip_custom'),
            'notes' => $this->filled('notes') ? (string) $this->input('notes') : null,
            'address' => $delivery ? $this->deliveryAddress() : null,
        ];
    }

    /** @return array<string, string|null> */
    private function deliveryAddress(): array
    {
        $instructions = $this->filled('instructions') ? (string) $this->input('instructions') : null;
        $saved = $this->savedAddress;

        if ($saved !== null) {
            return [
                'first_name' => $saved->user_address_first_name,
                'last_name' => $saved->user_address_last_name,
                'company' => $saved->user_address_company,
                'phone' => $saved->user_address_phone,
                'line_1' => $saved->user_address_line_1,
                'line_2' => $saved->user_address_line_2,
                'city' => app(DeliveryArea::class)->town($saved),
                'postal_code' => $saved->user_address_postal_code,
                'instructions' => $instructions,
            ];
        }

        return [
            'line_1' => (string) $this->input('street'),
            'line_2' => $this->filled('apt') ? (string) $this->input('apt') : null,
            'city' => (string) $this->input('city'),
            'postal_code' => (string) $this->input('zip'),
            'instructions' => $instructions,
        ];
    }
}
