<?php

namespace App\Http\Requests\Backend\Media;

use App\Rules\UploadedImage;
use App\Services\Media\ImageOwners;
use App\Services\Media\MediaSettings;
use Illuminate\Foundation\Http\FormRequest;

/** New images for a slot, or the one that replaces an image. */
class UploadImageRequest extends FormRequest
{
    /** At once. Making the copies takes a moment for each. */
    public const MAX_FILES = 10;

    /** Before the image is looked at. MediaController asks again, as it does for its other actions. */
    public function authorize(): bool
    {
        return $this->user()->can(ImageOwners::permission($this->route('owner')));
    }

    /** @return array<string, mixed> */
    public function rules(MediaSettings $settings): array
    {
        $slot = ImageOwners::slot($this->route('owner'), $this->route('slot'));
        $several = $slot->multiple && $this->route('media') === null;

        return [
            'images' => ['required', 'array', 'max:'.($several ? self::MAX_FILES : 1)],
            'images.*' => ['bail', 'required', 'file', 'max:'.$settings->maxUploadKb(), new UploadedImage($slot)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'images.required' => 'Choose an image.',
            'images.max' => 'Choose at most :max images at once.',
            'images.*.uploaded' => 'The image could not be uploaded. It may be larger than this server accepts.',
            'images.*.max' => 'The image can be at most '.app(MediaSettings::class)->maxUploadLabel().'.',
        ];
    }
}
