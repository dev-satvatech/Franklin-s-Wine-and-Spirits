<?php

namespace App\Http\Requests\Backend\Events;

use Illuminate\Foundation\Http\FormRequest;

/** The number of people in one booking, changed in the Guests card. */
class ChangeGuestsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['guest_count' => ['required', 'integer', 'min:1', 'max:100']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['guest_count.*' => 'Enter a number from 1 to 100.'];
    }

    protected function getRedirectUrl(): string
    {
        return route('admin.events.show', $this->route('event')).'#guests';
    }
}
