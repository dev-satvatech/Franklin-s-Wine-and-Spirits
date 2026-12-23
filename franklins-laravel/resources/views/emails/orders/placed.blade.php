{{-- Order email (App\Mail\OrderPlaced). --}}
<x-emails.layout :title="$forStore ? 'New web order '.$o['number'] : 'Thanks, '.$o['firstName'].'! Your order is in.'">
  @if ($forStore)
    <p style="margin:0 0 16px;">{{ $order->order_first_name }} {{ $order->order_last_name }} · {{ $order->order_phone }} · {{ $order->order_email }}</p>
  @else
    <p style="margin:0 0 16px;">Order <strong>{{ $o['number'] }}</strong> at {{ config('store.name') }}.</p>
  @endif

  <p style="margin:0 0 4px;"><strong>{{ $o['whenTitle'] }}:</strong> {{ $o['when'] }}</p>
  <p style="margin:0 0 16px;">{{ $o['where'] }}</p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:collapse;font-size:15px;line-height:1.5;color:#43373c;">
    @foreach ($o['items'] as $item)
      <tr>
        <td style="padding:8px 0;border-bottom:1px solid #e3dcdf;">{{ $item['quantity'] }} × {{ $item['name'] }}@if ($item['size']), {{ $item['size'] }}@endif<br><span style="color:#5e5257;">Tax {{ $item['tax'] }}</span></td>
        <td style="padding:8px 0;border-bottom:1px solid #e3dcdf;text-align:right;white-space:nowrap;">{{ $item['total'] }}</td>
      </tr>
    @endforeach
    <tr><td style="padding:8px 0;">Subtotal</td><td style="text-align:right;">{{ $o['subtotal'] }}</td></tr>
    @foreach ($o['promos'] as $promo)
      <tr><td style="padding:8px 0;">Promo{{ $promo['code'] ? ' ('.$promo['code'].')' : '' }}</td><td style="text-align:right;color:#15803d;">{{ $promo['discount'] }}</td></tr>
    @endforeach
    <tr><td style="padding:8px 0;">Delivery</td><td style="text-align:right;">{{ $o['fee'] }}</td></tr>
    <tr><td style="padding:8px 0;">Tax ({{ $o['taxRate'] }})</td><td style="text-align:right;">{{ $o['tax'] }}</td></tr>
    <tr><td style="padding:8px 0;font-weight:bold;color:#21161b;">Total</td><td style="text-align:right;font-weight:bold;color:#21161b;">{{ $o['total'] }}</td></tr>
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
</x-emails.layout>
