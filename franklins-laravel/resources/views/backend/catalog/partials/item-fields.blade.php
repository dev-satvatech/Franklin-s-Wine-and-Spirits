{{-- The website details of a product item. $id: start of the fields' ids, $bag, $item: ProductItem or null, $in: "items[0]" when the form has several items --}}
@use('App\Services\Products\ProductContentRules')
@php
  $in ??= null;
  $name = fn (string $field) => $in ? "{$in}[{$field}]" : $field;
  $units = ['' => '—'] + array_combine(ProductContentRules::VOLUME_UNITS, ProductContentRules::VOLUME_UNITS);
@endphp
<x-backend.field :name="$name('product_item_container')" :id="$id.'-container'" :bag="$bag" label="Container" optional maxlength="30" :value="$item?->product_item_container" />
<x-backend.field :name="$name('product_item_volume')" :id="$id.'-volume'" :bag="$bag" label="Volume" optional type="number" min="0" step="any" :value="$item?->product_item_volume" />
<x-backend.field :name="$name('product_item_volume_unit')" :id="$id.'-unit'" :bag="$bag" label="Volume unit" :options="$units" :value="$item?->product_item_volume_unit" />
<x-backend.field :name="$name('product_item_single_volume')" :id="$id.'-single'" :bag="$bag" label="Volume of one in a pack" optional type="number" min="0" step="any" :value="$item?->product_item_single_volume" />
<x-backend.field :name="$name('product_item_single_volume_unit')" :id="$id.'-single-unit'" :bag="$bag" label="Unit of one" :options="$units" :value="$item?->product_item_single_volume_unit" />
<x-backend.field :name="$name('product_item_pack_count')" :id="$id.'-pack'" :bag="$bag" label="Pack count" type="number" min="1" max="1000" required :value="$item?->product_item_pack_count ?? 1" />
<x-backend.field :name="$name('product_item_pack_note')" :id="$id.'-pack-note'" :bag="$bag" label="Pack note" optional maxlength="100" :value="$item?->product_item_pack_note" />
