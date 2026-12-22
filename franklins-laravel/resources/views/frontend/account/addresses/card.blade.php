{{-- One saved address with its actions. --}}
@php
  $isShipping = $address->user_address_type === \App\Enums\AddressType::Shipping;
  $which = $isShipping ? $address->user_address_line_1 : 'billing address';
@endphp
<div class="panel address-card">
  @if ($isShipping && $address->user_address_is_default)
    <p class="address-card__badge">Default</p>
  @endif
  <address>
    <strong>{{ $address->user_address_first_name }} {{ $address->user_address_last_name }}</strong><br>
    @if ($address->user_address_company){{ $address->user_address_company }}<br>@endif
    {{ $address->user_address_line_1 }}<br>
    @if ($address->user_address_line_2){{ $address->user_address_line_2 }}<br>@endif
    {{ $address->user_address_city }}, {{ $address->user_address_state }} {{ $address->user_address_postal_code }}
    @if ($address->user_address_phone)<br>{{ $address->user_address_phone }}@endif
  </address>
  @if ($isShipping && $address->user_address_delivery_instructions)
    <p class="address-card__note">{{ $address->user_address_delivery_instructions }}</p>
  @endif
  <div class="address-card__actions">
    <a class="account-action" href="{{ route('account.addresses.edit', $address) }}" data-address-form>Edit<span class="visually-hidden"> {{ $which }}</span></a>
    @if ($isShipping)
      <form method="post" action="{{ route('account.addresses.destroy', $address) }}" data-account-form data-confirm="Delete this address?" data-confirm-text="{{ $address->user_address_line_1 }}, {{ $address->user_address_city }}">
        @csrf
        @method('DELETE')
        <button class="account-action" type="submit">Delete<span class="visually-hidden"> {{ $which }}</span></button>
      </form>
      @unless ($address->user_address_is_default)
        <form method="post" action="{{ route('account.addresses.default', $address) }}" data-account-form>
          @csrf
          @method('PATCH')
          <button class="account-action" type="submit">Make default<span class="visually-hidden">: {{ $which }}</span></button>
        </form>
      @endunless
    @endif
  </div>
</div>
