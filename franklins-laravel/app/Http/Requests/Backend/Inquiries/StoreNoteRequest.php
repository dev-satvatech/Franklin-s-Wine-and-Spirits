<?php

namespace App\Http\Requests\Backend\Inquiries;

use App\Enums\InquiryNoteType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNoteRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Only claims have two kinds.
            'type' => $this->routeIs('admin.delivery-claims.*') ? ['required', Rule::enum(InquiryNoteType::class)] : ['exclude'],
            'note' => ['required', 'string', 'max:2000'],
            'email_customer' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['type.*' => 'Choose Admin Notes or Customer Notes. Refresh the page if you don’t see them.', 'note.max' => 'A note can be up to 2,000 characters.', 'note.*' => 'Write the note first.'];
    }

    public function type(): InquiryNoteType
    {
        return InquiryNoteType::tryFrom((string) $this->validated('type')) ?? InquiryNoteType::Admin;
    }

    /** An admin note of a claim never goes to the customer, whatever was sent along. */
    public function emails(): bool
    {
        return $this->boolean('email_customer') && ($this->type() === InquiryNoteType::Customer || ! $this->routeIs('admin.delivery-claims.*'));
    }
}
