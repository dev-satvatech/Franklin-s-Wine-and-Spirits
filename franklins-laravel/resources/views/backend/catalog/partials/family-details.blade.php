{{-- What all items of a product have in common, such as ABV and country. $family: ProductFamily, or null for a new one --}}
@use('App\Support\Countries')
@php
  $texts = ['state' => 'State', 'region' => 'Region', 'varietal' => 'Varietal', 'style' => 'Style', 'origin' => 'Origin', 'brewery' => 'Brewery', 'subtype' => 'Subtype'];
  $country = Countries::code($family?->product_family_country);
  $countries = Countries::options();
@endphp
<div class="edit-field--wide size__fields" role="group" aria-label="Product details">
  <x-backend.field name="product_family_abv" label="ABV %" optional type="number" min="0" max="100" step="any" :value="$family?->product_family_abv" />
  <x-backend.field name="product_family_ibu" label="IBU" optional type="number" min="0" step="any" :value="$family?->product_family_ibu" />
  <x-backend.field name="product_family_thc_mg" label="THC mg" optional type="number" min="0" step="any" :value="$family?->product_family_thc_mg" />
  <x-backend.field name="product_family_age_years" label="Age in years" optional type="number" min="0" max="200" :value="$family?->product_family_age_years" />
  {{-- Saved as a code. A text from before there was a list, that is no country, stays a choice. --}}
  <x-backend.field name="product_family_country" label="Country" optional :options="['' => 'No country'] + ($country === null || isset($countries[$country]) ? [] : [$country => $country]) + $countries" :value="$country" data-search-select="" data-noun="country" data-nouns="countries" />
  @foreach ($texts as $key => $label)
    <x-backend.field :name="'product_family_'.$key" :label="$label" optional maxlength="100" :value="$family?->{'product_family_'.$key}" />
  @endforeach
</div>
