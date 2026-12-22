{{-- Address fields. $prefix: "address" or "billing". $address: OrderEditForm's values. $towns: only for a delivery. --}}
<div class="edit-grid">
  <x-backend.edit-field :name="$prefix.'_first_name'" label="First name" :value="$address['first_name'] ?? $o['edit']['first_name']" max="100" />
  <x-backend.edit-field :name="$prefix.'_last_name'" label="Last name" :value="$address['last_name'] ?? $o['edit']['last_name']" max="100" />
  <x-backend.edit-field :name="$prefix.'_company'" label="Company" :value="$address['company']" optional />
  <x-backend.edit-field :name="$prefix.'_phone'" label="Phone" type="tel" :value="$address['phone']" max="20" optional />
  <x-backend.edit-field :name="$prefix.'_line_1'" label="Street address" :value="$address['line_1']" />
  <x-backend.edit-field :name="$prefix.'_line_2'" label="Apartment or suite" :value="$address['line_2']" optional />
  @isset($towns)
    <x-backend.edit-field :name="$prefix.'_city'" label="Town" type="select">
      @foreach ($towns as $town)<option @selected($town === $address['city'])>{{ $town }}</option>@endforeach
    </x-backend.edit-field>
  @else
    <x-backend.edit-field :name="$prefix.'_city'" label="City" :value="$address['city']" max="100" />
    <x-backend.edit-field :name="$prefix.'_state'" label="State" :value="$address['state']" max="100" />
  @endisset
  <x-backend.edit-field :name="$prefix.'_postal_code'" label="ZIP code" :value="$address['postal_code']" max="5" />
</div>
