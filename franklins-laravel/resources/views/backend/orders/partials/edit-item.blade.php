{{-- Quantity and Remove for one item, shown while editing. $field is empty in the template for added products. --}}
<span class="item__edit">
  <span class="stepper">
    <button type="button" data-qty-minus aria-label="Decrease quantity of {{ $name }}">−</button>
    <input type="number" min="1" max="999" name="{{ $field }}" value="{{ $quantity }}" form="edit-order" data-qty-input aria-label="Quantity of {{ $name }}">
    <button type="button" data-qty-plus aria-label="Increase quantity of {{ $name }}">+</button>
  </span>
  <button type="button" class="icon-btn" data-remove aria-label="Remove {{ $name }}"><x-backend.icon name="trash" /></button>
</span>
