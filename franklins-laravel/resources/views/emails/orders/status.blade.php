{{-- Status email (App\Mail\OrderStatusChanged). Same plain look as the order confirmation. --}}
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Order #{{ $order->order_number }}</title></head>
<body style="margin:0;padding:24px;background:#f7f4f2;font-family:Arial,Helvetica,sans-serif;color:#1d1a1b;">
  <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:8px;padding:24px;">
    <h1 style="font-size:20px;margin:0 0 8px;">{{ $order->order_first_name }}, {{ $heading }}.</h1>
    <p style="margin:0 0 16px;">Order <strong>#{{ $order->order_number }}</strong> at {{ config('store.name') }}.</p>
    <p style="margin:0 0 16px;">{{ $text }}</p>
    @if ($pay)
      <p style="margin:0 0 16px;"><strong>To pay {{ $delivery ? 'the driver' : 'at pickup' }}:</strong> {{ $pay }} (cash or card).</p>
    @endif
    @if ($handover)
      <p style="margin:0 0 16px;">You must be 21 or older. We check a valid photo ID {{ $delivery ? 'at the door' : 'at pickup' }}.</p>
    @endif
    @if ($orderUrl)
      <p style="margin:0 0 16px;"><a href="{{ $orderUrl }}" style="color:#5a192c;">See your order</a></p>
    @endif
    <p style="margin:0;">Questions? Call us at {{ config('store.phone') }}.</p>
  </div>
</body>
</html>
