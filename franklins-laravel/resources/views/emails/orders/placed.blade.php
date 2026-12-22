{{-- Order email (App\Mail\OrderPlaced). Plain, inline-styled HTML that reads well in any mail app. --}}
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Order {{ $o['number'] }}</title></head>
<body style="margin:0;padding:24px;background:#f7f4f2;font-family:Arial,Helvetica,sans-serif;color:#1d1a1b;">
  <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:8px;padding:24px;">
    @if ($forStore)
      <h1 style="font-size:20px;margin:0 0 8px;">New web order {{ $o['number'] }}</h1>
      <p style="margin:0 0 16px;">{{ $order->order_first_name }} {{ $order->order_last_name }} · {{ $order->order_phone }} · {{ $order->order_email }}</p>
    @else
      <h1 style="font-size:20px;margin:0 0 8px;">Thanks, {{ $o['firstName'] }}! Your order is in.</h1>
      <p style="margin:0 0 16px;">Order <strong>{{ $o['number'] }}</strong> at {{ config('store.name') }}.</p>
    @endif

    <p style="margin:0 0 4px;"><strong>{{ $o['whenTitle'] }}:</strong> {{ $o['when'] }}</p>
    <p style="margin:0 0 16px;">{{ $o['where'] }}</p>

    <table role="presentation" style="width:100%;border-collapse:collapse;font-size:14px;">
      @foreach ($o['items'] as $item)
        <tr>
          <td style="padding:6px 0;border-bottom:1px solid #eee;">{{ $item['quantity'] }} × {{ $item['name'] }}@if ($item['size']), {{ $item['size'] }}@endif<br><span style="color:#6b6466;">Tax {{ $item['tax'] }}</span></td>
          <td style="padding:6px 0;border-bottom:1px solid #eee;text-align:right;white-space:nowrap;">{{ $item['total'] }}</td>
        </tr>
      @endforeach
      <tr><td style="padding:6px 0;">Subtotal</td><td style="text-align:right;">{{ $o['subtotal'] }}</td></tr>
      @foreach ($o['promos'] as $promo)
        <tr><td style="padding:6px 0;">Promo{{ $promo['code'] ? ' ('.$promo['code'].')' : '' }}</td><td style="text-align:right;color:#15803d;">{{ $promo['discount'] }}</td></tr>
      @endforeach
      <tr><td style="padding:6px 0;">Delivery</td><td style="text-align:right;">{{ $o['fee'] }}</td></tr>
      <tr><td style="padding:6px 0;">Tax ({{ $o['taxRate'] }})</td><td style="text-align:right;">{{ $o['tax'] }}</td></tr>
      <tr><td style="padding:6px 0;font-weight:bold;">Total</td><td style="text-align:right;font-weight:bold;">{{ $o['total'] }}</td></tr>
    </table>

    <p style="margin:16px 0 4px;"><strong>Payment:</strong> {{ $o['payment'] }}</p>
    <p style="margin:0 0 16px;">You must be 21 or older. We check a valid photo ID {{ $o['idWhere'] }}.</p>
    @if ($o['notes'])
      <p style="margin:0 0 16px;"><strong>Notes:</strong> {{ $o['notes'] }}</p>
    @endif
    @if ($inAccount && ! $forStore)
      <p style="margin:0 0 16px;">You already have an account with us, so we added this order to it. <a href="{{ route('account.orders') }}" style="color:#5a192c;">Sign in to see it</a>.</p>
    @endif
    @unless ($forStore)
      <p style="margin:0;">Questions or need to cancel? Call us at {{ config('store.phone') }}.</p>
    @endunless
  </div>
</body>
</html>
