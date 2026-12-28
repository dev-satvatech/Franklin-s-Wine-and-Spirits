{{-- Adding or editing a coupon. $coupon, $departments: key => name, $products: the chosen sizes, $scope and $usage (not on a new coupon): CouponDetails --}}
@use('App\Enums\CouponDiscountType')
@use('App\Enums\CouponStatus')
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'select2/select2.min.css', 'quill/quill.snow.css', 'admin-catalog', 'admin-media'], 'js' => ['jquery/jquery.min.js', 'select2/select2.min.js', 'admin-multi-select', 'quill/quill.js', 'admin-editor', 'admin-media', 'admin-catalog']])

@php($new = ! $coupon->exists)
@section('title', $new ? 'Add coupon' : $coupon->coupon_code)
@section('page_class', 'page--detail')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.coupons.index'), 'label' => 'Back to coupons'])
<div class="detail-head" data-part="head">
  @includeWhen($new, 'backend.catalog.partials.new-head', ['title' => 'Add coupon', 'meta' => 'A promo code customers enter in the cart.'])
  @includeUnless($new, 'backend.catalog.partials.coupon-head')
</div>

<div class="detail-grid">
  <section class="card" aria-labelledby="content-title">
    <h2 class="card__title" id="content-title">Coupon</h2>
    <form method="post" action="{{ $new ? route('admin.coupons.store') : route('admin.coupons.update', $coupon) }}" class="settings-form" data-catalog-form novalidate>
      @csrf
      @unless ($new) @method('PUT') @endunless
      <x-backend.editable :can="$new ? 'coupons.create' : 'coupons.edit'" :button="$new ? 'Add coupon' : 'Save changes'">
        <div class="settings-fields">
          <x-backend.field name="coupon_code" label="Code" required maxlength="50" autocapitalize="characters" spellcheck="false" :value="$coupon->coupon_code" hint="Saved in capitals. Customers can type it either way." />
          <x-backend.status-switch name="coupon_status" :on="CouponStatus::Active->value" :off="$coupon->coupon_status->whenOff()->value" :value="$coupon->coupon_status->value" hint="An active coupon is also shown to everyone on the Our Deals page." />
          <x-backend.field name="coupon_description" label="Description" optional type="textarea" rows="4" :value="$coupon->coupon_description" data-rich-text hint="Customers see it on the Our Deals page. At most 500 characters." />
          <x-backend.field name="coupon_discount_type" label="Discount type" :options="[CouponDiscountType::Percentage->value => 'Percentage (%)', CouponDiscountType::Fixed->value => 'Fixed amount ($)']" :value="$coupon->coupon_discount_type->value" />
          <x-backend.field name="coupon_amount" label="Discount" type="number" min="0" step="0.01" inputmode="decimal" required :value="$coupon->coupon_amount" hint="Percent or dollars. The state’s minimum markup isn’t checked." />
          <x-backend.status-switch name="coupon_allow_free_delivery" label="Free delivery" yes="Yes" no="No" :value="(int) $coupon->coupon_allow_free_delivery" hint="Also takes off the delivery fee." />
          <x-backend.field name="coupon_expiry_date" label="Expiry date" optional type="date" :value="$coupon->coupon_expiry_date?->toDateString()" hint="The last day it works." />
          <x-backend.field name="coupon_minimum_spend" label="Minimum order ($)" type="number" min="0" step="0.01" inputmode="decimal" :value="$coupon->coupon_minimum_spend" hint="0 is no minimum." />
          <x-backend.field name="coupon_maximum_spend" label="Maximum order ($)" optional type="number" min="0" step="0.01" inputmode="decimal" :value="$coupon->coupon_maximum_spend" hint="It doesn’t work on larger orders." />
        </div>

        <h3 class="form-part">Limits</h3>
        <div class="settings-fields">
          <x-backend.field name="coupon_usage_limit" label="Uses in total" type="number" min="0" inputmode="numeric" :value="$coupon->coupon_usage_limit" hint="0 is no limit." />
          <x-backend.field name="coupon_usage_per_user" label="Uses per customer" type="number" min="0" inputmode="numeric" :value="$coupon->coupon_usage_per_user" hint="0 is no limit." />
          <x-backend.field name="coupon_usage_limit_product" label="Bottles or packs per product" type="number" min="0" inputmode="numeric" :value="$coupon->coupon_usage_limit_product" hint="How many of each product get the discount. 0 is all of them." />
          <x-backend.status-switch name="coupon_individual_use" label="Only on its own" yes="Yes" no="No" :value="(int) $coupon->coupon_individual_use" hint="It can’t be combined with other codes." />
        </div>

        <h3 class="form-part">Products</h3>
        <p class="settings-hint">With nothing chosen, the coupon works on every product. A product gets the discount when it or its department is chosen.</p>
        <div class="settings-fields">
          <x-backend.multi-select name="coupon_product_type" label="Only these departments" :options="$departments" :selected="$coupon->productTypeList()" placeholder="Every department" search="Search departments" />
          <x-backend.multi-select name="coupon_products" label="Only these products" :options="$products" :selected="$coupon->productList()" :url="route('admin.coupons.products')" placeholder="Every product" search="Search products" hint="Search by name, brand, barcode or POS ID. Each size is its own choice." />
          <x-backend.multi-select name="coupon_exclude_product_type" label="Not these departments" :options="$departments" :selected="$coupon->excludedProductTypeList()" placeholder="None" search="Search departments" />
          <x-backend.multi-select name="coupon_exclude_products" label="Not these products" :options="$products" :selected="$coupon->excludedProductList()" :url="route('admin.coupons.products')" placeholder="None" search="Search products" hint="These never get the discount, even when their department is chosen." />
        </div>
      </x-backend.editable>
    </form>
  </section>

  <div class="stack">
  @unless ($new)
  <section class="card" aria-labelledby="usage-title">
    <h2 class="card__title" id="usage-title">Usage</h2>
    <div data-part="usage">@include('backend.catalog.partials.coupon-usage')</div>
  </section>
  <section class="card" aria-labelledby="scope-title">
    <h2 class="card__title" id="scope-title">Where it works</h2>
    <div data-part="scope">@include('backend.catalog.partials.coupon-scope')</div>
  </section>
  @endunless
  @include('backend.catalog.partials.images-card', ['module' => 'coupons', 'model' => $coupon, 'title' => 'Image'])
  @unless ($new)
  @include('backend.catalog.partials.delete-card', [
    'can' => 'coupons.delete', 'url' => route('admin.coupons.destroy', $coupon), 'noun' => 'coupon', 'name' => $coupon->coupon_code, 'blocked' => null,
    'note' => $usage['orders'] > 0 ? 'Orders that used it keep the code and their discount. Its list of orders here is lost. Set it to Inactive to keep it.' : 'No order has used it.',
  ])
  @endunless
  </div>
</div>
@endsection
