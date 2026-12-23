<?php

namespace App\Http\Requests\Backend\Notifications;

use App\Enums\AnnouncementDisplay;
use App\Enums\AnnouncementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnnouncementRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
            'type' => ['required', Rule::enum(AnnouncementType::class)],
            'display' => ['required', Rule::enum(AnnouncementDisplay::class)],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['body' => 'message'];
    }

    /** @return array<string, mixed> by column */
    public function fields(): array
    {
        return collect($this->validated())->mapWithKeys(fn ($value, $key) => ["staff_announcement_{$key}" => $value])->all();
    }
}
