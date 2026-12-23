<?php

namespace App\Http\Requests\Backend\Inquiries;

use App\Models\User;
use App\Services\Inquiries\ClaimStaffRequests;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The admins chosen with "Notify admin" on a claim, and the message to them. */
class NotifyAdminRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $admins = app(ClaimStaffRequests::class)->admins($this->user())->modelKeys();

        return [
            'admins' => ['bail', 'required', 'array'],
            'admins.*' => ['integer', 'distinct', Rule::in($admins)],
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'admins.required' => 'Select at least one admin.',
            'admins.*' => 'Someone you selected is no longer an admin. Refresh the page and select again.',
            'message.max' => 'The message can be up to 500 characters.',
        ];
    }

    /** @return Collection<int, User> */
    public function admins(): Collection
    {
        return User::whereKey($this->validated('admins'))->get();
    }
}
