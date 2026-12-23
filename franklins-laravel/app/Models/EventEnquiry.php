<?php

namespace App\Models;

use App\Enums\InquiryStatus;
use App\Models\Contracts\Inquiry;
use Database\Factories\EventEnquiryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One enquiry from the Weddings, Parties & Events page. The lists below are the form's choices: the page
 * shows them and EventEnquiryRequest accepts nothing else.
 */
#[Fillable([
    'event_enquiry_first_name',
    'event_enquiry_last_name',
    'event_enquiry_email',
    'event_enquiry_phone',
    'event_enquiry_contact_by',
    'event_enquiry_type',
    'event_enquiry_date',
    'event_enquiry_guests',
    'event_enquiry_hours',
    'event_enquiry_venue',
    'event_enquiry_drinks',
    'event_enquiry_budget',
    'event_enquiry_fulfilment',
    'event_enquiry_details',
    'event_enquiry_age_confirmed_at',
    'event_enquiry_notified_at',
])]
class EventEnquiry extends Model implements Inquiry
{
    /** @use HasFactory<EventEnquiryFactory> */
    use HasFactory;

    public const STATUSES = [
        InquiryStatus::Pending, InquiryStatus::Confirmed, InquiryStatus::OnHold, InquiryStatus::Completed,
        InquiryStatus::Rejected, InquiryStatus::Spam,
    ];

    public const CONTACT_BY = ['Call', 'Text', 'Email'];

    public const TYPES = [
        'Wedding or reception', 'Rehearsal dinner', 'Engagement party', 'Birthday or anniversary', 'Graduation',
        'Holiday party', 'Company event', 'Tailgate or game day', 'Other',
    ];

    public const HOURS = ['2 hours', '3 hours', '4 hours', '5 hours', '6 hours or more'];

    public const DRINKS = [
        'Wine', 'Champagne and sparkling', 'Beer', 'Spirits and cocktails', 'Seltzers and ready-to-drink', 'Not sure yet',
    ];

    public const BUDGETS = ['Under $250', '$250 to $500', '$500 to $1,000', '$1,000 to $2,500', '$2,500 or more', 'Not sure yet'];

    public const FULFILMENT = ['Pickup', 'Delivery', 'Not sure'];

    public const MAX_GUESTS = 2000;

    protected $table = 'event_enquiries';

    protected $primaryKey = 'event_enquiry_id';

    protected $attributes = ['event_enquiry_status' => 'pending'];

    const CREATED_AT = 'event_enquiry_created_at';

    const UPDATED_AT = 'event_enquiry_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'event_enquiry_status' => InquiryStatus::class,
            'event_enquiry_date' => 'date:Y-m-d',
            'event_enquiry_guests' => 'integer',
            'event_enquiry_drinks' => 'array',
            'event_enquiry_age_confirmed_at' => 'datetime',
            'event_enquiry_notified_at' => 'datetime',
        ];
    }

    public static function statuses(): array
    {
        return self::STATUSES;
    }

    public function status(): InquiryStatus
    {
        return $this->event_enquiry_status;
    }

    public function setStatus(InquiryStatus $status): void
    {
        $this->event_enquiry_status = $status;
    }

    public function title(): string
    {
        return 'Inquiry #'.$this->getKey();
    }

    public function customerName(): string
    {
        return $this->event_enquiry_first_name.' '.$this->event_enquiry_last_name;
    }

    public function customerEmail(): string
    {
        return $this->event_enquiry_email;
    }

    public function details(): array
    {
        return array_filter([
            'Name' => $this->customerName(),
            'Email' => $this->event_enquiry_email,
            'Phone' => $this->event_enquiry_phone,
            'Best way to get in touch' => $this->event_enquiry_contact_by,
            'Type of event' => $this->event_enquiry_type,
            'Event date' => $this->event_enquiry_date->format('l, F j, Y'),
            'Guests' => number_format($this->event_enquiry_guests),
            'Length' => $this->event_enquiry_hours,
            'Venue or town' => $this->event_enquiry_venue,
            'Drinks' => implode(', ', $this->event_enquiry_drinks ?? []),
            'Budget' => $this->event_enquiry_budget,
            'Pickup or delivery' => $this->event_enquiry_fulfilment,
        ], fn ($value) => $value !== null && $value !== '');
    }

    public function message(): array
    {
        return ['Anything else', $this->event_enquiry_details];
    }

    public function notes(): HasMany
    {
        return $this->hasMany(InquiryNote::class, 'event_enquiry_id', 'event_enquiry_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(InquiryActivity::class, 'event_enquiry_id', 'event_enquiry_id');
    }
}
