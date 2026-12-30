<?php

namespace App\Http\Requests\Backend\PosImports;

use Illuminate\Support\Number;

/** A CSV file from BottlePOS. What is in it is checked after it is stored, because refused files are kept too (ImportFiles). */
class UploadPosFileRequest extends ChooseRowsRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['file' => ['bail', 'required', 'file', 'extensions:csv', 'max:'.config('bottlepos.import.max_kilobytes')]] + parent::rules();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'file.required' => 'Choose a CSV file.',
            'file.extensions' => 'Choose a .csv file, as BottlePOS exports it.',
            'file.max' => 'The file is larger than '.Number::fileSize(config('bottlepos.import.max_kilobytes') * 1024).'.',
            'file.*' => 'The file could not be uploaded. It may be larger than this server accepts.',
        ] + parent::messages();
    }
}
