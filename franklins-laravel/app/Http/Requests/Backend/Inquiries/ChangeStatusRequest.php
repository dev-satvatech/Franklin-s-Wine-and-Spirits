<?php

namespace App\Http\Requests\Backend\Inquiries;

use App\Enums\InquiryStatus;
use App\Models\DeliveryClaim;
use App\Models\EventEnquiry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A status button. Resolving or rejecting a claim needs the reason too. */
class ChangeStatusRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $claim = $this->routeIs('admin.delivery-claims.*');
        $status = InquiryStatus::tryFrom($this->string('status')->toString());

        return [
            'status' => ['required', Rule::enum(InquiryStatus::class)->only($claim ? DeliveryClaim::STATUSES : EventEnquiry::STATUSES)],
            'reason' => $claim && $status?->needsReason() ? ['required', 'string', 'max:2000'] : ['exclude'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'status.*' => 'Choose a status.',
            'reason.max' => 'The reason can be up to 2,000 characters.',
            'reason.*' => 'Write the resolution or rejection reason first.',
        ];
    }

    public function status(): InquiryStatus
    {
        return InquiryStatus::from($this->validated('status'));
    }
}
