{{-- One size of the product: its website details, tags, and what BottlePOS says. $size, $family, $tags --}}
@use('App\Enums\ProductStatus')
@php
  $item = $size['item'];
  $bag = 'item-'.$item->product_item_id;
  $failed = $errors->getBag($bag);
  $ticked = $failed->any() ? array_map('intval', (array) old('tags', [])) : $size['tagIds'];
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
          @include('backend.catalog.partials.item-fields', ['part' => 'main', 'id' => $bag])
          @include('backend.catalog.partials.item-fields', ['part' => 'more', 'id' => $bag])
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

    @can('products.delete')
      <div class="size__delete">
        <h3>Delete this product item</h3>
        <p class="settings-text">{{ $size['blocked'] ?? 'Only this item is deleted. The product and its other items stay.' }}</p>
        <form method="post" action="{{ route('admin.products.items.destroy', [$family, $item]) }}" data-confirm-form data-confirm="Delete the product item “{{ $size['label'] }}”?" data-confirm-note="{{ $size['goes'] }}">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn--danger-outline" @disabled($size['blocked'])><x-backend.icon name="trash" class="icon" />Delete product item<span class="sr-only"> {{ $size['label'] }}</span></button>
        </form>
      </div>
    @endcan
  </div>
</details>
