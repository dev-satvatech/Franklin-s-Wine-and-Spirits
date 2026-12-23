<?php

namespace App\Http\Requests\Backend\Inquiries;

/** One status, and for claims its reason, for every ticked row. */
class BulkStatusRequest extends ChangeStatusRequest
{
    use SelectsInquiries;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->selectionRules() + parent::rules();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return $this->selectionMessages() + parent::messages();
    }
}
