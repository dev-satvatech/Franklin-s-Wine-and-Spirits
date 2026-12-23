{{--
    Delivery address. Signed-in customers choose a saved shipping address or "Add a new address"; everyone else types
    one. An address outside the delivery area is listed but can't be chosen. order.js shows the typed fields only for a
    new address, and replaces this whole block after signing in on the page.

    $addresses: CheckoutController::savedAddresses(); $err: first error of a field; $mode: pickup or delivery
--}}
@php
  $usable = collect($addresses)->whereNotNull('town');
  $choice = (string) old('address_id', $usable->first()['id'] ?? 'new');
  $chosen = $usable->firstWhere('id', (int) $choice);
  $typing = $chosen === null;
  $typedRequired = $mode === 'delivery' && $typing;
@endphp
<div class="address-block" data-address-block>
  @if ($addresses)
    <fieldset class="when" id="address-choice" tabindex="-1" aria-describedby="address-choice-error">
      <legend class="when__legend">Where should we deliver?</legend>
      @foreach ($addresses as $address)
        <label class="choice{{ $address['town'] === null ? ' choice--off' : '' }}">
          <input type="radio" name="address_id" value="{{ $address['id'] }}" @checked($chosen && $chosen['id'] === $address['id']) @disabled($address['town'] === null) data-address-choice data-instructions="{{ $address['instructions'] }}">
          <span><strong>{{ $address['name'] }}</strong>@if ($address['default']) <span class="choice__tag">Default</span>@endif
            <span class="choice__text">{{ $address['line'] }}</span>
            @if ($address['town'] === null)<span class="choice__text">Outside our delivery area</span>@endif
          </span>
        </label>
      @endforeach
      <label class="choice"><input type="radio" name="address_id" value="new" @checked($typing) data-address-choice> <span><strong>Add a new address</strong></span></label>
      <p class="field-wrap__error" id="address-choice-error" data-error-for="address-choice" @if (! $err('address_id')) hidden @endif>{{ $err('address_id') }}</p>
    </fieldset>
  @endif

  <div class="field-grid" data-new-address>
    <div class="field-wrap field-wrap--wide">
      <label class="field-wrap__label" for="street">Street address</label>
      <input class="field" id="street" name="street" type="text" autocomplete="address-line1" maxlength="255" value="{{ old('street') }}" @if ($typedRequired) required @endif aria-describedby="street-error" @if ($err('street')) aria-invalid="true" @endif>
      <p class="field-wrap__error" id="street-error" data-error-for="street" @if (! $err('street')) hidden @endif>{{ $err('street') }}</p>
    </div>
    <div class="field-wrap field-wrap--wide">
      <label class="field-wrap__label" for="apt">Apartment, suite or unit <span class="field-wrap__opt">(optional)</span></label>
      <input class="field" id="apt" name="apt" type="text" autocomplete="address-line2" maxlength="255" value="{{ old('apt') }}" aria-describedby="apt-error" @if ($err('apt')) aria-invalid="true" @endif>
      <p class="field-wrap__error" id="apt-error" data-error-for="apt" @if (! $err('apt')) hidden @endif>{{ $err('apt') }}</p>
    </div>
    <div class="field-wrap field-wrap--half">
      <label class="field-wrap__label" for="city">City</label>
      <span class="select select--block">
        <select id="city" name="city" data-missing="Choose {{ $deliveryRules->townList('or') }}." autocomplete="address-level2" @if ($typedRequired) required @endif aria-describedby="city-error" @if ($err('city')) aria-invalid="true" @endif>
          <option value="">Choose a city</option>
          @foreach ($deliveryRules->towns() as $town)
            <option @selected(old('city') === $town)>{{ $town }}</option>
          @endforeach
        </select>
        <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg>
      </span>
      <p class="field-wrap__error" id="city-error" data-error-for="city" @if (! $err('city')) hidden @endif>{{ $err('city') }}</p>
    </div>
    <div class="field-wrap field-wrap--half">
      <label class="field-wrap__label" for="zip">ZIP code</label>
      <input class="field" id="zip" name="zip" type="text" autocomplete="postal-code" inputmode="numeric" maxlength="5" value="{{ old('zip') }}" @if ($typedRequired) required @endif aria-describedby="zip-error" @if ($err('zip')) aria-invalid="true" @endif>
      <p class="field-wrap__error" id="zip-error" data-error-for="zip" @if (! $err('zip')) hidden @endif>{{ $err('zip') }}</p>
    </div>
    @auth
      <label class="check field-wrap--wide">
        <input type="checkbox" id="save-address" name="save_address" value="1" @checked(old('save_address'))>
        <span>Save this address to my account</span>
      </label>
    @endauth
  </div>

  <div class="field-wrap">
    <label class="field-wrap__label" for="instructions">Delivery instructions <span class="field-wrap__opt">(optional)</span></label>
    <textarea class="field field--area" id="instructions" name="instructions" rows="2" maxlength="500" placeholder="Gate code, where to park, which door">{{ old('instructions', $chosen['instructions'] ?? '') }}</textarea>
  </div>
</div>
