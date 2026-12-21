{{--
  Home page "Visit us or get it delivered". Everything comes from the options table through the view composer
  in AppServiceProvider: $store (StoreDetails: address, phone, map, directions) and $visit (StoreHours: store
  and delivery hours by day, upcoming holidays). A missing setting hides its part instead of showing a gap.
--}}
<section class="section section--last" id="visit" aria-labelledby="visit-title">
  <div class="container">
    <h2 class="section-title" id="visit-title">Visit us or get it delivered</h2>
    <div class="visit-grid">
      <div class="info-card">
        <h3 class="info-card__title">Store hours</h3>
        <dl class="hours">
          @foreach ($visit['store'] as $row)
            <dt>{{ $row['days'] }}</dt><dd>{{ $row['hours'] }}</dd>
          @endforeach
        </dl>
        @if ($visit['holidays'] !== [])
          <h4 class="info-card__subtitle">Holiday closures</h4>
          <ul class="holidays" role="list">
            @foreach ($visit['holidays'] as $holiday)
              <li><time datetime="{{ $holiday['date'] }}">{{ $holiday['label'] }}</time> <span class="holidays__closed">Closed</span></li>
            @endforeach
          </ul>
        @endif
        <a class="link-icon" href="tel:{{ $store['phone_href'] }}">
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-phone"></use></svg>
          <span>Call <span class="nowrap">{{ $store['phone'] }}</span></span>
        </a>
      </div>
      <div class="info-card">
        <h3 class="info-card__title">Delivery hours</h3>
        <dl class="hours">
          @foreach ($visit['delivery'] as $row)
            <dt>{{ $row['days'] }}</dt><dd>{{ $row['hours'] }}</dd>
          @endforeach
        </dl>
        <p class="info-card__note">We deliver to {{ implode(', ', array_slice(config('store.delivery.towns'), 0, -1)) }} and {{ last(config('store.delivery.towns')) }}.</p>
        <a class="link-icon" href="{{ url('/delivery') }}">
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-pin"></use></svg>
          <span>Check your address</span>
        </a>
      </div>
      <div class="info-card info-card--map">
        @if ($store['map_embed_url'] !== '')
          <iframe class="map-embed" src="{{ $store['map_embed_url'] }}" title="Map showing {{ $store['name'] }}, {{ $store['short_address'] }}"
                  loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
        @else
          <div class="ph ph--map" aria-hidden="true"></div>
        @endif
        <div class="info-card__footer">
          <address>{{ $store['line_1'] }}@if ($store['line_2'] !== '')<br>{{ $store['line_2'] }}@endif @if ($store['city_line'] !== '')<br>{{ $store['city_line'] }}@endif</address>
          <a class="btn btn--outline" href="{{ $store['directions_url'] }}" target="_blank" rel="noopener">
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-navigation"></use></svg>
            <span>Get directions<span class="visually-hidden"> (opens in a new tab)</span></span>
          </a>
        </div>
      </div>
    </div>
  </div>
</section>
