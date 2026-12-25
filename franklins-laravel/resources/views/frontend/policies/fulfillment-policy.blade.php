{{--
    The existing website works this page out from the store's settings, and so does this one: pickup hours from
    Hours & delivery, delivery areas and fees from the Delivery rules card on the Storeback Setting page, as at checkout.

    $pickupHours: today's ['09:00 AM', '09:00 PM'], or null when the store is closed today. $deliveryRules: DeliveryRules.
--}}
<h2 id="picking-info">Pickup Info</h2>
@if ($pickupHours)
  <p>Pickup is available between {{ $pickupHours[0] }} - {{ $pickupHours[1] }}.</p>
@endif
<p>Pickup schedule is available on the checkout - choose your pickup time from available hours list.</p>

<h2 id="delivery-info">Delivery Info</h2>
<ul>
  <li>Delivery areas: {{ $deliveryRules->townList() }}</li>
  <li>Delivery fee: {{ $deliveryRules->price() }}</li>
  @if ($deliveryRules->minimum() !== '')
    <li>{{ $deliveryRules->minimum() }} order</li>
  @endif
</ul>
