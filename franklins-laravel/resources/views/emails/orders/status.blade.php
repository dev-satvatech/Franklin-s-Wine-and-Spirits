{{-- Status email (App\Mail\OrderStatusChanged). --}}
<x-emails.layout :title="$order->order_first_name.', '.$heading.'.'">
  <p style="margin:0 0 16px;">Order <strong>#{{ $order->order_number }}</strong> at {{ config('store.name') }}.</p>
  <p style="margin:0 0 16px;">{{ $text }}</p>
  @if ($pay)
    <p style="margin:0 0 16px;"><strong>To pay {{ $delivery ? 'the driver' : 'at pickup' }}:</strong> {{ $pay }} (cash or card).</p>
  @endif
  @if ($handover)
    <p style="margin:0 0 16px;">You must be 21 or older. We check a valid photo ID {{ $delivery ? 'at the door' : 'at pickup' }}.</p>
  @endif
  @if ($orderUrl)
    <x-emails.button :url="$orderUrl">See your order</x-emails.button>
  @endif
  <p style="margin:0;">Questions? Call us at {{ config('store.phone') }}.</p>
</x-emails.layout>
