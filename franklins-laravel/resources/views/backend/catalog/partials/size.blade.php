{{-- One size of the product: its website details, tags, and what BottlePOS says. $size, $family, $tags --}}
@use('App\Enums\ProductStatus')
@use('App\Services\Products\ProductContentRules')
@php
  $item = $size['item'];
  $bag = 'item-'.$item->product_item_id;
  $failed = $errors->getBag($bag);
  $units = ['' => '—'] + array_combine(ProductContentRules::VOLUME_UNITS, ProductContentRules::VOLUME_UNITS);
  $ticked = $failed->any() ? array_map('intval', (array) old('tags', [])) : $size['tagIds'];
  $texts = ['country' => 'Country', 'state' => 'State', 'region' => 'Region', 'varietal' => 'Varietal', 'style' => 'Style', 'origin' => 'Origin', 'brewery' => 'Brewery', 'subtype' => 'Subtype'];
@endphp
<details class="size" id="size-{{ $item->product_item_id }}" @if ($failed->any()) open @endif>
  <summary data-part="size-{{ $item->product_item_id }}">
    @include('backend.catalog.partials.size-summary')
  </summary>
  <div class="size__body">
    <h3>From BottlePOS <span class="chip">Read-only</span></h3>
    @if ($size['pos'] === [])
      <p class="info__muted">This size isn’t linked to a BottlePOS item, so it can’t be ordered.</p>
    @else
      @foreach ($size['pos'] as $pos)
        <dl class="info-grid pos">
          @foreach (['name' => 'Name', 'id' => 'POS ID', 'department' => 'Department', 'price' => 'Price', 'sale' => 'Sale price', 'stock' => 'Stock', 'active' => 'Active', 'synced' => 'Last seen'] as $key => $label)
            <div class="info"><dt class="info__label">{{ $label }}</dt><dd class="info__text">{{ $pos[$key] }}</dd></div>
          @endforeach
        </dl>
      @endforeach
    @endif
    <p class="info__text"><strong>Barcodes:</strong> {{ implode(', ', $size['barcodes']) ?: '—' }}</p>

    <x-backend.image-slot :owner="$item" :name="$item::IMAGE_COLLECTION" />

    <h3>Website details</h3>
    <form method="post" action="{{ route('admin.products.items.update', [$family, $item]) }}" class="settings-form" data-catalog-form novalidate>
      @csrf
      @method('PUT')
      <x-backend.editable can="products.edit" button="Save this size">
        <div class="size__fields">
          <x-backend.status-switch name="product_item_status" :id="$bag.'-status'" :bag="$bag" :on="ProductStatus::Published->value" :off="$item->product_item_status->whenOff()->value" :value="$item->product_item_status->value" />
          <x-backend.field name="product_item_sort_order" :id="$bag.'-sort'" :bag="$bag" label="Sort order" type="number" min="0" max="65535" required :value="$item->product_item_sort_order" />
          <x-backend.field name="product_item_web_title" :id="$bag.'-title'" :bag="$bag" label="Website title" optional maxlength="255" :value="$item->product_item_web_title" />
          <x-backend.field name="product_item_container" :id="$bag.'-container'" :bag="$bag" label="Container" optional maxlength="30" :value="$item->product_item_container" />
          <x-backend.field name="product_item_volume" :id="$bag.'-volume'" :bag="$bag" label="Volume" optional type="number" min="0" step="any" :value="$item->product_item_volume" />
          <x-backend.field name="product_item_volume_unit" :id="$bag.'-unit'" :bag="$bag" label="Volume unit" :options="$units" :value="$item->product_item_volume_unit" />
          <x-backend.field name="product_item_single_volume" :id="$bag.'-single'" :bag="$bag" label="Volume of one in a pack" optional type="number" min="0" step="any" :value="$item->product_item_single_volume" />
          <x-backend.field name="product_item_single_volume_unit" :id="$bag.'-single-unit'" :bag="$bag" label="Unit of one" :options="$units" :value="$item->product_item_single_volume_unit" />
          <x-backend.field name="product_item_pack_count" :id="$bag.'-pack'" :bag="$bag" label="Pack count" type="number" min="1" max="1000" required :value="$item->product_item_pack_count" />
          <x-backend.field name="product_item_pack_note" :id="$bag.'-pack-note'" :bag="$bag" label="Pack note" optional maxlength="100" :value="$item->product_item_pack_note" />
          <x-backend.field name="product_item_abv" :id="$bag.'-abv'" :bag="$bag" label="ABV %" optional type="number" min="0" max="100" step="any" :value="$item->product_item_abv" />
          <x-backend.field name="product_item_ibu" :id="$bag.'-ibu'" :bag="$bag" label="IBU" optional type="number" min="0" step="any" :value="$item->product_item_ibu" />
          <x-backend.field name="product_item_thc_mg" :id="$bag.'-thc'" :bag="$bag" label="THC mg" optional type="number" min="0" step="any" :value="$item->product_item_thc_mg" />
          <x-backend.field name="product_item_age_years" :id="$bag.'-age'" :bag="$bag" label="Age in years" optional type="number" min="0" max="200" :value="$item->product_item_age_years" />
          @foreach ($texts as $key => $label)
            <x-backend.field :name="'product_item_'.$key" :id="$bag.'-'.$key" :bag="$bag" :label="$label" optional maxlength="100" :value="$item->{'product_item_'.$key}" />
          @endforeach
        </div>
        <fieldset class="tag-choices">
          <legend>Tags</legend>
          @foreach ($tags as $tag)
            <label class="email-check"><input type="checkbox" name="tags[]" value="{{ $tag->product_tag_id }}" @checked(in_array($tag->product_tag_id, $ticked, true))><x-backend.tag-pill :tag="$tag" /></label>
          @endforeach
          @if (($inactive = $size['tags']->where('product_tag_is_active', false))->isNotEmpty())
            <p class="tag-choices__off">Inactive: @foreach ($inactive as $tag)<x-backend.tag-pill :tag="$tag" /> @endforeach <span class="settings-hint">They stay on this size, and show again when the tag is active.</span></p>
          @endif
          <span class="edit-field__error" data-error="tags">{{ $failed->first('tags.*') }}</span>
        </fieldset>
      </x-backend.editable>
    </form>
  </div>
</details>
