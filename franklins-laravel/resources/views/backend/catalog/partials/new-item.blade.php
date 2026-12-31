{{-- One product item on the page of a new product. $i: its number in the form, or "__i__" in the template that admin-catalog.js copies. $tags --}}
@php
  $id = 'item-'.$i;
  $ticked = array_map('intval', (array) old("items.{$i}.tags", []));
@endphp
<section class="new-item" data-new-item aria-labelledby="{{ $id }}-heading">
  <div class="new-item__head">
    <h3 id="{{ $id }}-heading" tabindex="-1">Product item <span data-item-number>{{ is_int($i) ? $i + 1 : '' }}</span></h3>
    <button type="button" class="btn btn--sm btn--danger-outline" data-item-remove hidden>Remove<span class="sr-only"> this product item</span></button>
  </div>
  <div class="size__fields">
    <x-backend.field :name="'items['.$i.'][upc]'" :id="$id.'-upc'" label="UPC" required maxlength="32" inputmode="numeric" spellcheck="false" />
    @include('backend.catalog.partials.item-fields', ['part' => 'main', 'id' => $id, 'bag' => 'default', 'item' => null, 'in' => 'items['.$i.']'])
  </div>
  <details class="new-item__more">
    <summary>More details and tags</summary>
    <div class="size__fields">
      @include('backend.catalog.partials.item-fields', ['part' => 'more', 'id' => $id, 'bag' => 'default', 'item' => null, 'in' => 'items['.$i.']'])
    </div>
    <fieldset class="tag-choices">
      <legend>Tags</legend>
      @foreach ($tags as $tag)
        <label class="email-check"><input type="checkbox" name="items[{{ $i }}][tags][]" value="{{ $tag->product_tag_id }}" @checked(in_array($tag->product_tag_id, $ticked, true))><x-backend.tag-pill :tag="$tag" /></label>
      @endforeach
      <span class="edit-field__error" data-error="items.{{ $i }}.tags">{{ $errors->first("items.{$i}.tags.*") }}</span>
    </fieldset>
  </details>
</section>
