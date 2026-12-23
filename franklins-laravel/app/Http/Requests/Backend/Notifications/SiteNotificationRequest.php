<?php

namespace App\Http\Requests\Backend\Notifications;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

class SiteNotificationRequest extends FormRequest
{
    /** Kilobytes. */
    public const MAX_IMAGE = 5120;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:600'],
            // http(s), or a page of this site. Never javascript:, and no "//other-site" or "/\other-site".
            'url' => ['nullable', 'string', 'max:500', 'regex:~^(https?://[^\s/\\\\][^\s\\\\]*|/(?!/)[^\s\\\\]*)$~i'],
            'published' => ['required', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_IMAGE, 'dimensions:max_width=6000,max_height=6000'],
            'remove_image' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'url.regex' => 'Enter a full address starting with https://, or a page of this website starting with /, for example /deals.',
            'image.uploaded' => 'The image could not be uploaded. It may be larger than this server accepts.',
            'image.max' => 'The image can be at most '.(self::MAX_IMAGE / 1024).' MB.',
            'image.dimensions' => 'The image can be at most 6000 by 6000 pixels.',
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
