<?php

namespace App\Services\Admin\Catalog;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Models\Coupon;
use App\Services\Admin\OrderText;
use App\Services\Coupons\CouponCalculator;
use App\Services\Settings\StoreSettings;
use App\Support\Money;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** @extends CatalogListing<Coupon> */
class CouponListing extends CatalogListing
{
    public function __construct(OrderText $text, private readonly CouponCalculator $calculator)
    {
        parent::__construct($text);
    }

    public function noun(): string
    {
        return 'coupon';
    }

    public function placeholder(): string
    {
        return 'Coupon code or description';
    }

    public function route(): string
    {
        return 'admin.coupons.index';
    }

    public function sorts(): array
    {
        return [
            '' => 'Sort: Newest first', 'oldest' => 'Sort: Oldest first', 'code' => 'Sort: Code A to Z', 'code_desc' => 'Sort: Code Z to A',
            'ending' => 'Sort: Ending soonest', 'used' => 'Sort: Most used',
        ];
    }

    protected function defineFilters(): array
    {
        return [
            'status' => CatalogFilter::select('Status', 'All statuses', array_combine(
                array_map(fn (CouponStatus $status) => strtolower($status->name), CouponStatus::cases()),
                array_map(fn (CouponStatus $status) => $status->label(), CouponStatus::cases()),
            )),
            'type' => CatalogFilter::select('Discount type', 'All discount types', ['percentage' => 'Percentage', 'fixed' => 'Fixed amount', 'delivery' => 'Free delivery']),
            'validity' => CatalogFilter::select('Validity', 'Any validity', [
                'valid' => 'Can be used today', 'expired' => 'Expired', 'no_end' => 'No expiry date', 'used_up' => 'Used up',
            ]),
        ];
    }

    protected function query(): Builder
    {
        return Coupon::query();
    }

    protected function narrow(Builder $query, CatalogFilters $filters): void
    {
        match ($filters->get('status')) {
            'active' => $query->where('coupon_status', CouponStatus::Active),
            'inactive' => $query->where('coupon_status', CouponStatus::Inactive),
            'expired' => $query->where('coupon_status', CouponStatus::Expired),
            default => null,
        };
        match ($filters->get('type')) {
            'percentage' => $query->where('coupon_discount_type', CouponDiscountType::Percentage)->where('coupon_amount', '>', 0),
            'fixed' => $query->where('coupon_discount_type', CouponDiscountType::Fixed)->where('coupon_amount', '>', 0),
            'delivery' => $query->where('coupon_allow_free_delivery', true),
            default => null,
        };
        match ($filters->get('validity')) {
            'valid' => $query->available(),
            'expired' => $query->where(fn (Builder $q) => $q->where('coupon_expiry_date', '<', now(StoreSettings::timezone())->toDateString())
                ->orWhere('coupon_status', CouponStatus::Expired)),
            'no_end' => $query->whereNull('coupon_expiry_date'),
            'used_up' => $query->where('coupon_usage_limit', '>', 0)->whereColumn('coupon_used', '>=', 'coupon_usage_limit'),
            default => null,
        };
    }

    protected function order(Builder $query, string $sort): void
    {
        match ($sort) {
            'oldest' => $query->orderBy('coupon_created_at')->orderBy('coupon_id'),
            'code' => $query->orderBy('coupon_code'),
            'code_desc' => $query->orderByDesc('coupon_code'),
            // The ones that still run first, then without an end, then the ones that are over.
            'ending' => $query->orderByRaw('CASE WHEN coupon_expiry_date IS NULL THEN 1 WHEN coupon_expiry_date < ? THEN 2 ELSE 0 END', [now(StoreSettings::timezone())->toDateString()])
                ->orderBy('coupon_expiry_date'),
            'used' => $query->orderByDesc('coupon_used')->orderBy('coupon_code'),
            default => $query->orderByDesc('coupon_created_at'),
        };
        $query->orderByDesc('coupon_id');
    }

    protected function search(Builder $query, string $search): void
    {
        $this->words($query, $search, ['coupon_code', 'coupon_description']);
    }

    protected function load(Builder $query): void {}

    /** @param  Coupon  $model */
    protected function row(Model $model): array
    {
        $minimum = Money::toCents($model->coupon_minimum_spend);
        $maximum = $model->coupon_maximum_spend === null ? null : Money::toCents($model->coupon_maximum_spend);

        return $this->suggestion($model) + [
            'id' => $model->getKey(),
            'description' => RichText::plain($model->coupon_description),
            'type' => Money::toCents($model->coupon_amount) > 0 ? $model->coupon_discount_type->label() : 'No discount',
            'minimum' => $minimum > 0 ? Money::format($minimum) : '—',
            'maximum' => $maximum === null ? null : 'Up to '.Money::format($maximum),
            'used' => number_format($model->coupon_used),
            'limit' => $model->coupon_usage_limit > 0 ? 'of '.number_format($model->coupon_usage_limit) : 'No limit',
            'ends' => $model->coupon_expiry_date?->format('M j, Y') ?? 'No expiry',
            'over' => $model->isExpired(),
            'added' => $this->date($model->coupon_created_at),
            'deleteUrl' => route('admin.coupons.destroy', $model),
        ];
    }

    /** @param  Coupon  $model */
    protected function suggestion(Model $model): array
    {
        return [
            'url' => route('admin.coupons.show', $model),
            'title' => $model->coupon_code,
            'note' => $this->calculator->label($model),
            'status' => $model->coupon_status->label(),
            'css' => $model->coupon_status->css(),
        ];
    }
}
