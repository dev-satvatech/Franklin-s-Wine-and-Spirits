<?php

namespace App\Models;

use App\Enums\InquiryNoteType;
use App\Enums\InquiryStatus;
use App\Models\Contracts\Inquiry;
use Database\Factories\DeliveryClaimFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One claim from the Delivery & Shipping Claims page. The lists below are the form's choices: the page shows them
 * and DeliveryClaimRequest accepts nothing else. The customer sees it in My Account only when it has a user_id: see
 * DeliveryClaimService.
 */
#[Fillable([
    'user_id',
    'delivery_claim_name',
    'delivery_claim_email',
    'delivery_claim_phone',
    'delivery_claim_order_number',
    'delivery_claim_address',
    'delivery_claim_method',
    'delivery_claim_type',
    'delivery_claim_reason',
    'delivery_claim_wants',
    'delivery_claim_notified_at',
])]
class DeliveryClaim extends Model implements Inquiry
{
    /** @use HasFactory<DeliveryClaimFactory> */
    use HasFactory;

    public const STATUSES = [
        InquiryStatus::Pending, InquiryStatus::OnHold, InquiryStatus::Resolved, InquiryStatus::Rejected, InquiryStatus::Spam,
    ];

    public const METHODS = ['Delivery', 'Shipping'];

    public const TYPES = ['Damage', 'Loss'];

    public const WANTS = ['Replacement', 'Refund'];

    protected $primaryKey = 'delivery_claim_id';

    protected $attributes = ['delivery_claim_status' => 'pending'];

    const CREATED_AT = 'delivery_claim_created_at';

    const UPDATED_AT = 'delivery_claim_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['delivery_claim_status' => InquiryStatus::class, 'delivery_claim_notified_at' => 'datetime'];
    }

    public static function statuses(): array
    {
        return self::STATUSES;
    }

    public function status(): InquiryStatus
    {
        return $this->delivery_claim_status;
    }

    public function setStatus(InquiryStatus $status): void
    {
        $this->delivery_claim_status = $status;
    }

    public function title(): string
    {
        return 'Claim #'.$this->getKey();
    }

    public function customerName(): string
    {
        return $this->delivery_claim_name;
    }

    public function customerEmail(): string
    {
        return $this->delivery_claim_email;
    }

    public function details(): array
    {
        return array_filter([
            'Full Name' => $this->delivery_claim_name,
            'Email Address' => $this->delivery_claim_email,
            'Phone Number' => $this->delivery_claim_phone,
            'Order Number' => $this->delivery_claim_order_number,
            'Delivery Address' => $this->delivery_claim_address,
            'Delivery or Shipping' => $this->delivery_claim_method,
            'Claim Type' => $this->delivery_claim_type,
            'How can we make it right?' => $this->delivery_claim_wants,
        ]);
    }

    public function message(): array
    {
        return ['Reason for Request', $this->delivery_claim_reason];
    }

    /** The customer's account. @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(InquiryNote::class, 'delivery_claim_id', 'delivery_claim_id');
    }

    /** The only notes that may be shown or emailed to the customer. @return HasMany<InquiryNote, $this> */
    public function customerNotes(): HasMany
    {
        return $this->notes()->where('inquiry_note_type', InquiryNoteType::Customer);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(InquiryActivity::class, 'delivery_claim_id', 'delivery_claim_id');
    }
}
