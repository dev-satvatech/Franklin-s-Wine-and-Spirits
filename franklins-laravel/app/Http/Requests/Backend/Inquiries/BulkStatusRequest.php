<?php

namespace App\Http\Requests\Backend\Inquiries;

use App\Enums\InquiryStatus;
use App\Services\Admin\InquiryListing;

/** One status, and for claims its reason, for every ticked row. */
class BulkStatusRequest extends ChangeStatusRequest
{
    use SelectsInquiries;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = $this->selectionRules() + parent::rules();
        if ($this->emails()) {
            $rules['ids'] = ['bail', 'required', 'array', 'max:'.InquiryListing::MAX_EMAILED];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ($this->emails() ? ['ids.max' => 'Resolve or reject at most :max claims at a time, because each customer gets an email.'] : [])
            + $this->selectionMessages() + parent::messages();
    }

    private function emails(): bool
    {
        return $this->routeIs('admin.delivery-claims.*') && InquiryStatus::tryFrom($this->string('status')->toString())?->needsReason();
    }
}
