<section class="card card--flush" data-items-card aria-labelledby="items-title">
  <div class="card__bar">
    <h2 class="card__title" id="items-title">Items</h2>
    <span class="chip" data-items-chip>{{ $o['units'] }} {{ Str::plural('unit', $o['units']) }} · {{ count($o['items']) }} {{ Str::plural('product', count($o['items'])) }}</span>
  </div>
  <ul class="items" data-items>
    @foreach ($o['items'] as $item)
      <li class="item" data-item data-cents="{{ $item['cents'] }}" data-product="{{ $item['productId'] }}">
        <span class="item__img"><img src="{{ $item['image'] }}" alt="" width="48" height="56" loading="lazy"></span>
        <span class="item__text">
          <span class="item__name">{{ $item['name'] }}</span>
          <span class="item__meta">{{ implode(' · ', array_filter([$item['size'], 'UPC '.($item['upc'] ?: '—'), 'POS ID '.($item['posId'] ?: '—')])) }}</span>
        </span>
        <span class="item__qty">{{ $item['unitPrice'] }} × {{ $item['quantity'] }}</span>
        @if ($o['edit'])
          @include('backend.orders.partials.edit-item', ['field' => "items[{$item['id']}]", 'name' => $item['name'], 'quantity' => $item['quantity']])
        @endif
        <span class="item__total" data-line-total>{{ $item['total'] }}</span>
      </li>
    @endforeach
  </ul>

  @if ($o['edit'])
    <template data-item-template>
      <li class="item is-added" data-item>
        <span class="item__img"><img src="" alt="" width="48" height="56"></span>
        <span class="item__text"><span class="item__name"></span><span class="item__meta"></span></span>
        @include('backend.orders.partials.edit-item', ['field' => '', 'name' => '', 'quantity' => 1])
        <span class="item__total" data-line-total></span>
      </li>
    </template>
    <div class="add-product" data-edit hidden>
      <label for="add-product" class="sr-only">Add a product</label>
      <div class="add-product__field">
        <x-backend.icon name="search" />
        <input id="add-product" type="search" placeholder="Add a product: search name, UPC or POS ID" autocomplete="off" data-add-search>
      </div>
      <ul class="add-product__results" data-add-results hidden></ul>
    </div>
    <div class="add-coupon" data-edit hidden>
      <label for="add-coupon">Promo code</label>
      <div class="add-coupon__row">
        <input id="add-coupon" type="text" class="input-select" maxlength="100" autocomplete="off" autocapitalize="characters" spellcheck="false" aria-describedby="add-coupon-error" data-coupon-input>
        <button type="button" class="btn btn--secondary" data-coupon-apply>Apply</button>
      </div>
      <p class="edit-field__error" id="add-coupon-error" role="alert" data-coupon-error></p>
      <ul class="add-coupon__list" aria-label="Codes you are adding" data-coupons></ul>
    </div>
  @endif

  <div class="totals-wrap" data-totals>
    @include('backend.orders.partials.totals')
  </div>
</section>
