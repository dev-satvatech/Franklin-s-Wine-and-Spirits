@inject('calculator', 'App\Services\Coupons\CouponCalculator')
@include('backend.catalog.partials.head', [
  'title' => $coupon->coupon_code,
  'status' => $coupon->coupon_status->label(),
  'css' => $coupon->coupon_status->css(),
  'meta' => $calculator->label($coupon).($coupon->isExpired() ? ' · Expired '.$coupon->coupon_expiry_date->format('M j, Y') : ''),
  'view' => null,
])
