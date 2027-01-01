{{-- $o: the saved order, or OrderEditForm::totals() while editing. --}}
<dl class="totals">
  <dt>Subtotal</dt><dd>{{ $o['subtotal'] }}</dd>
  @foreach ($o['promos'] as $promo)
    <dt>Promo{{ $promo['code'] ? ' '.$promo['code'] : '' }}</dt><dd>{{ $promo['discount'] }}</dd>
  @endforeach
  @if ($o['delivery'])<dt>Delivery fee</dt><dd>{{ $o['fee'] }}</dd>@endif
  <dt>Tax ({{ $o['taxRate'] }})</dt><dd>{{ $o['tax'] }}</dd>
  @if ($o['tip'])<dt>{{ $o['tip']['label'] }}</dt><dd>{{ $o['tip']['amount'] }}</dd>@endif
  <dt class="totals__grand">Total</dt><dd class="totals__grand">{{ $o['total'] }}</dd>
  <dt class="totals__note">Payment</dt><dd class="totals__note">{{ $o['payment']['label'] }}</dd>
</dl>
