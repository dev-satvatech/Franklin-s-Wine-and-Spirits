<?php

namespace App\Http\Requests\Backend\Notifications;

use App\Rules\UploadedImage;
use App\Services\Media\MediaSettings;
use App\Support\SiteLink;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

class SiteNotificationRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:600'],
            'url' => ['nullable', 'string', 'max:500', SiteLink::RULE],
            'published' => ['required', 'boolean'],
            'image' => ['bail', 'nullable', new UploadedImage, 'max:'.app(MediaSettings::class)->maxUploadKb()],
            'remove_image' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'url.regex' => SiteLink::MESSAGE,
            'image.uploaded' => 'The image could not be uploaded. It may be larger than this server accepts.',
            'image.max' => 'The image can be at most '.app(MediaSettings::class)->maxUploadLabel().'.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['body' => 'description', 'url' => 'link'];
    }

    /** @return array<string, mixed> by column */
    public function fields(): array
    {
        return Arr::mapWithKeys($this->safe(['title', 'body', 'url']) + ['url' => null], fn ($value, $key) => ["site_notification_{$key}" => $value]);
    }
}
