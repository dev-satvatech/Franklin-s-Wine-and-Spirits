<?php

namespace App\Models\Contracts;

use App\Enums\InquiryStatus;
use App\Models\InquiryActivity;
use App\Models\InquiryNote;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An event enquiry or a delivery claim: something a customer sent that staff follow up with a status and notes.
 *
 * @phpstan-require-extends Model
 */
interface Inquiry
{
    /** @return list<InquiryStatus> the statuses it can have, in the order of the buttons */
    public static function statuses(): array;

    public function status(): InquiryStatus;

    /** Without saving. */
    public function setStatus(InquiryStatus $status): void;

    /** "Inquiry #12" or "Claim #12" */
    public function title(): string;

    public function customerName(): string;

    public function customerEmail(): string;

    /** @return array<string, string> what the customer filled in, label => value, without empty answers and the long text */
    public function details(): array;

    /** @return array{0: string, 1: string|null} label and words of the long text */
    public function message(): array;

    /** @return HasMany<InquiryNote, Model> */
    public function notes(): HasMany;

    /** @return HasMany<InquiryActivity, Model> */
    public function activities(): HasMany;
}
