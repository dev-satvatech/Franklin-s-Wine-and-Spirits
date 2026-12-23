<?php

namespace App\Http\Requests\Frontend;

use App\Models\DeliveryClaim;
use App\Services\Settings\StoreDetails;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Checks the Delivery & Shipping Claims form. claims.js shows these messages next to the fields. */
class DeliveryClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** The hidden "website" field is invisible to people; only spam bots fill it in. */
    public function isSpam(): bool
    {
        return $this->filled('website');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email_address'))) {
            $this->merge(['email_address' => mb_strtolower($this->input('email_address'))]);
        }
        // 10-digit US numbers become "(615) 555-0100"; anything else stays as typed and fails the rule.
        if (is_string($this->input('phone_number'))) {
            $this->merge(['phone_number' => StoreDetails::displayPhone($this->input('phone_number'))]);
        }
    }

    public function rules(): array
    {
        if ($this->isSpam()) {
            return [];
        }

        return [
            'full_name' => ['required', 'string', 'max:200'],
            'email_address' => ['required', 'string', 'email', 'max:255'],
            'phone_number' => ['required', 'string', 'regex:/^\(\d{3}\) \d{3}-\d{4}$/D'],
            'order_number' => ['required', 'string', 'max:50'],
            'delivery_address' => ['required', 'string', 'max:500'],
            'delivery_or_shipping' => ['required', Rule::in(DeliveryClaim::METHODS)],
            'claim_type' => ['required', Rule::in(DeliveryClaim::TYPES)],
            'reason_for_request' => ['required', 'string', 'max:2000'],
            'refund_or_replacement' => ['nullable', Rule::in(DeliveryClaim::WANTS)],
        ];
    }

    public function messages(): array
    {
        return [
            'full_name.*' => 'Enter your full name.',
            'email_address.*' => 'Enter an email address like name@example.com.',
            'phone_number.*' => 'Enter a 10-digit phone number.',
            'order_number.*' => 'Enter your order number.',
            'delivery_address.*' => 'Enter the delivery address.',
            'delivery_or_shipping.*' => 'Choose delivery or shipping.',
            'claim_type.*' => 'Choose the claim type.',
            'reason_for_request.max' => 'Keep the reason under 2,000 characters.',
            'reason_for_request.*' => 'Enter the reason for your request.',
            'refund_or_replacement.*' => 'Choose replacement or refund.',
        ];
    }

    /** @return array<string, mixed> the columns of the new DeliveryClaim */
    public function claimData(): array
    {
        $data = $this->validated();

        return [
            'delivery_claim_name' => $data['full_name'],
            'delivery_claim_email' => $data['email_address'],
            'delivery_claim_phone' => $data['phone_number'],
            'delivery_claim_order_number' => $data['order_number'],
            'delivery_claim_address' => $data['delivery_address'],
            'delivery_claim_method' => $data['delivery_or_shipping'],
            'delivery_claim_type' => $data['claim_type'],
            'delivery_claim_reason' => $data['reason_for_request'],
            'delivery_claim_wants' => $data['refund_or_replacement'] ?? null,
        ];
    }
}
