@props(['delivery'])
<span class="fulfil fulfil--{{ $delivery ? 'delivery' : 'pickup' }}"><x-backend.icon :name="$delivery ? 'truck' : 'bag'" width="2.2" />{{ $delivery ? 'Delivery' : 'Pickup' }}</span>
