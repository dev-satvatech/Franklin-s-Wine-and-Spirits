{{-- Replaces the Delivery or Pickup card while editing. --}}
@php($edit = $o['edit'])
<section class="card" aria-labelledby="edit-fulfilment-title" data-edit hidden>
  <h2 class="card__title" id="edit-fulfilment-title">Pickup or delivery</h2>
  <div class="edit-choice" role="radiogroup" aria-labelledby="edit-fulfilment-title">
    @foreach (['pickup' => 'Pickup', 'delivery' => 'Delivery'] as $kind => $label)
      <label class="method__opt"><input type="radio" name="fulfilment" value="{{ $kind }}" form="edit-order" data-kind @checked($kind === $edit['kind'])><span class="method__title">{{ $label }}</span></label>
    @endforeach
  </div>
  @foreach ($edit['slots'] as $kind => $days)
    <div data-kind-only="{{ $kind }}" @if ($kind !== $edit['kind']) hidden @endif>
      <x-backend.edit-field :name="$kind.'_slot'" :label="$kind === 'delivery' ? 'Delivery time' : 'Pickup time'" type="select">
        @if ($kind === $edit['kind'] && $edit['chosen'])<option value="keep" selected>{{ $edit['chosen'] }}</option>@endif
        <option value="asap">As soon as possible</option>
        @foreach ($days as $day)
          <optgroup label="{{ $day['label'] }}">
            @foreach ($day['times'] as $time)<option value="{{ $day['value'] }} {{ $time['value'] }}">{{ $day['label'] }}, {{ $time['label'] }}</option>@endforeach
          </optgroup>
        @endforeach
      </x-backend.edit-field>
    </div>
  @endforeach
  <div class="edit-stack" data-kind-only="delivery" @if ($edit['kind'] !== 'delivery') hidden @endif>
    <h3 class="info__label">Deliver to</h3>
    @include('backend.orders.partials.edit-address', ['prefix' => 'address', 'address' => $edit['address'], 'towns' => $edit['towns']])
    <x-backend.edit-field name="address_delivery_instructions" label="Delivery instructions" type="textarea" :value="$edit['address']['delivery_instructions']" max="500" optional />
  </div>
  <x-backend.edit-field name="notes" label="Order note from the customer" type="textarea" :value="$edit['notes']" max="1000" optional />
</section>
