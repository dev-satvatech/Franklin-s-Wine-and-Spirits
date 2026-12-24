<?php

namespace App\Models;

use App\Enums\InquiryNoteAuthor;
use App\Enums\InquiryNoteType;
use App\Models\Contracts\Inquiry;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A note on an event enquiry or a delivery claim. The customer sees only the customer notes on their own claim. Written by InquiryNotes. */
#[Fillable([
    'user_id',
    'inquiry_note_type',
    'inquiry_note_author',
    'inquiry_note_author_name',
    'inquiry_note_author_email',
    'inquiry_note_body',
])]
class InquiryNote extends Model
{
    protected $primaryKey = 'inquiry_note_id';

    protected $attributes = ['inquiry_note_type' => 'admin'];

    const CREATED_AT = 'inquiry_note_created_at';

    const UPDATED_AT = 'inquiry_note_updated_at';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['inquiry_note_type' => InquiryNoteType::class, 'inquiry_note_author' => InquiryNoteAuthor::class];
    }

    /** @return BelongsTo<EventEnquiry, $this> */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(EventEnquiry::class, 'event_enquiry_id', 'event_enquiry_id');
    }

    /** @return BelongsTo<DeliveryClaim, $this> */
    public function claim(): BelongsTo
    {
        return $this->belongsTo(DeliveryClaim::class, 'delivery_claim_id', 'delivery_claim_id');
    }

    public function inquiry(): Inquiry
    {
        return $this->delivery_claim_id !== null ? $this->claim : $this->enquiry;
    }

    public function isFromCustomer(): bool
    {
        return $this->inquiry_note_author === InquiryNoteAuthor::Customer;
    }
}
