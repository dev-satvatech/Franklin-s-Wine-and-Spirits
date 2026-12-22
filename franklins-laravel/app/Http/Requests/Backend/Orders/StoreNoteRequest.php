<?php

namespace App\Http\Requests\Backend\Orders;

use App\Enums\OrderNoteType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNoteRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'note_type' => ['required', Rule::enum(OrderNoteType::class)],
            'note' => ['required', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['note.required' => 'Write the note first.', 'note.max' => 'A note can be up to 1,000 characters.'];
    }

    public function type(): OrderNoteType
    {
        return OrderNoteType::from($this->validated('note_type'));
    }
}
