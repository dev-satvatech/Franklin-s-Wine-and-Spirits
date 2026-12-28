<?php

namespace App\Http\Requests\Backend\Settings;

use App\Services\Settings\OptionField;
use App\Services\Settings\OptionForm;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;

/** One card of settings: options[option id] => value. The rules come from what is stored, never from the browser. */
class UpdateOptionsRequest extends FormRequest
{
    /** @var Collection<int, OptionField>|null */
    private ?Collection $fields = null;

    /** @return Collection<int, OptionField> the options that were sent, by id */
    public function fields(): Collection
    {
        return $this->fields ??= app(OptionForm::class)->fields(array_values(array_filter($this->ids(), is_int(...))));
    }

    /** Three pages save here, each with a permission of its own, so every option that is sent needs the one of its page. */
    public function authorize(): bool
    {
        return $this->fields()->every(fn (OptionField $field) => $this->user()->can(OptionForm::permission($field->key)));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'options' => ['bail', 'required', 'array', function (string $attribute, mixed $value, Closure $fail) {
                if ($this->fields()->count() !== count($value)) {
                    $fail('Some of these settings are not there any more. Refresh the page and try again.');
                }
            }],
            ...$this->fields()->flatMap(fn (OptionField $field) => $field->rules())->all(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'options.required' => 'There is nothing to save.',
            'options.*.required' => 'Fill in this setting.',
            'options.*.in' => 'Choose one from the list.',
            'options.*.numeric' => 'Enter a number.',
            'options.*.between' => 'Enter a number from :min to :max.',
            'options.*.integer' => 'Enter a whole number.',
            'options.*.decimal' => 'Use at most two decimals, like 4.99.',
            'options.*.email' => 'Enter an email address, like name@example.com.',
            'options.*.url' => 'Enter a full web address, starting with https://.',
            'options.*.regex' => 'Enter a phone number, like (615) 555-0100.',
            'options.*.max' => 'This is too long.',
            'options.*.*.open.required' => 'Enter when the store opens, or tick Closed.',
            'options.*.*.close.required' => 'Enter when the store closes, or tick Closed.',
            'options.*.*.*.date_format' => 'Enter a time, like 09:00.',
            'options.*.*.close.after' => 'Closing time must be later than opening time.',
        ];
    }

    /** @return list<int|string> */
    private function ids(): array
    {
        $options = $this->input('options');

        return is_array($options) ? array_keys($options) : [];
    }
}
