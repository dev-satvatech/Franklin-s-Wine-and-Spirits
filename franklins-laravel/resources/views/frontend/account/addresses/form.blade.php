{{-- Add or edit an address. Used in the page (addresses/edit) and in the dialog opened by account.js. --}}
@php
  $isShipping = $address->user_address_type === \App\Enums\AddressType::Shipping;
  $bag = $errors->getBag('address');
  $state = $bag->any() ? old('state', $address->user_address_state) : $address->user_address_state;
@endphp
<form method="post" novalidate data-account-form
  action="{{ $address->exists ? route('account.addresses.update', $address) : route('account.addresses.store', $isShipping ? 'shipping' : 'billing') }}">
  @csrf
  @if ($address->exists)
    @method('PATCH')
  @endif
  @include('frontend.account.partials.form-errors', ['bag' => 'address', 'prefix' => 'address-'])
  <div class="field-grid">
    <x-frontend.field bag="address" id="address-first-name" name="first_name" label="First name" :value="$address->user_address_first_name" autocomplete="given-name" maxlength="100" required />
    <x-frontend.field bag="address" id="address-last-name" name="last_name" label="Last name" :value="$address->user_address_last_name" autocomplete="family-name" maxlength="100" required />
    <x-frontend.field bag="address" id="address-company" name="company" label="Company" :value="$address->user_address_company" autocomplete="organization" optional maxlength="255" />
    <x-frontend.field bag="address" id="address-phone" name="phone" label="Phone" type="tel" :value="$address->user_address_phone" autocomplete="tel" optional maxlength="20" />
    <div class="field-wrap--wide"><x-frontend.field bag="address" id="address-line-1" name="line_1" label="Street address" :value="$address->user_address_line_1" autocomplete="address-line1" maxlength="255" required /></div>
    <div class="field-wrap--wide"><x-frontend.field bag="address" id="address-line-2" name="line_2" label="Apartment, suite, etc." :value="$address->user_address_line_2" autocomplete="address-line2" optional maxlength="255" /></div>
    <x-frontend.field bag="address" id="address-city" name="city" label="City" :value="$address->user_address_city" autocomplete="address-level2" maxlength="100" required />
    <div class="address-form__pair">
      <div class="field-wrap">
        <label class="field-wrap__label" for="address-state">State</label>
        <span class="select select--block">
          <select id="address-state" name="state" autocomplete="address-level1" required @if ($bag->has('state')) aria-invalid="true" aria-describedby="address-state-error" @endif>
            <option value="">Choose</option>
            @foreach (config('us_states') as $code => $name)
              <option value="{{ $code }}" @selected($state === $code)>{{ $name }}</option>
            @endforeach
          </select>
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg>
        </span>
        @if ($bag->has('state'))
          <p class="field-wrap__error" id="address-state-error">{{ $bag->first('state') }}</p>
        @endif
      </div>
      <x-frontend.field bag="address" id="address-postal-code" name="postal_code" label="ZIP code" :value="$address->user_address_postal_code" autocomplete="postal-code" inputmode="numeric" maxlength="10" required />
    </div>
    @if ($isShipping)
      <div class="field-wrap field-wrap--wide">
        <label class="field-wrap__label" for="address-delivery-instructions">Delivery instructions <span class="field-wrap__opt">(optional)</span></label>
        <textarea class="field field--area" id="address-delivery-instructions" name="delivery_instructions" maxlength="500" rows="2">{{ $bag->any() ? old('delivery_instructions') : $address->user_address_delivery_instructions }}</textarea>
      </div>
      @unless ($address->exists && $address->user_address_is_default)
        <label class="check field-wrap--wide">
          <input type="checkbox" name="is_default" value="1" @checked($bag->any() && old('is_default'))>
          <span>Make this my default shipping address</span>
        </label>
      @endunless
    @endif
  </div>
  <div class="account-dialog__actions">
    <button class="btn btn--primary" type="submit">Save address</button>
    <a class="btn btn--outline" href="{{ \App\Services\Account\AccountPage::url('addresses') }}" data-form-cancel>Cancel</a>
  </div>
</form>
