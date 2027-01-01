<?php

namespace App\Enums;

use App\Services\Admin\Reports\CouponReport;
use App\Services\Admin\Reports\DoorDashReport;
use App\Services\Admin\Reports\OrderReport;
use App\Services\Admin\Reports\PaymentReport;
use App\Services\Admin\Reports\ProductReport;
use App\Services\Admin\Reports\ReportSource;
use App\Services\Admin\Reports\SalesReport;

/** The Admin Panel's reports, in tab order. The value is the end of the address: /portal/reports/sales. */
enum ReportType: string
{
    case Sales = 'sales';
    case Products = 'products';
    case Orders = 'orders';
    case Payments = 'payments';
    case Coupons = 'coupons';
    case DoorDash = 'doordash';

    public function label(): string
    {
        return match ($this) {
            self::Sales => 'Sales',
            self::Products => 'Products',
            self::Orders => 'Orders',
            self::Payments => 'Payments & tax',
            self::Coupons => 'Coupons',
            self::DoorDash => 'DoorDash',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Sales => 'Website orders by the day they were placed, without cancelled and refunded orders.',
            self::Products => 'What website orders sold, without cancelled and refunded orders.',
            self::Orders => 'How website orders were handled, by the day they were placed. Every status counts.',
            self::Payments => 'Money by the day staff took it, and refunds by the day staff recorded them.',
            self::Coupons => 'Orders placed with a promo code, without cancelled and refunded orders.',
            self::DoorDash => 'What customers paid for delivery and what DoorDash charged the store, by the day the driver was booked.',
        };
    }

    /** The permission to open it, besides the one for all reports. */
    public function permission(): string
    {
        return match ($this) {
            self::Payments => 'reports.payments',
            self::DoorDash => 'reports.doordash',
            default => 'reports.view',
        };
    }

    /** @return class-string<ReportSource> */
    public function source(): string
    {
        return match ($this) {
            self::Sales => SalesReport::class,
            self::Products => ProductReport::class,
            self::Orders => OrderReport::class,
            self::Payments => PaymentReport::class,
            self::Coupons => CouponReport::class,
            self::DoorDash => DoorDashReport::class,
        };
    }

    public function filtersByFulfilment(): bool
    {
        return in_array($this, [self::Sales, self::Products, self::Orders], true);
    }
}
