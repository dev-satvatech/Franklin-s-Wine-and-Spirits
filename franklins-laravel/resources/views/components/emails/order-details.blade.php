{{-- The whole order, in the order confirmation, the store's new-order email and every status email.
     $o: App\Services\Orders\OrderPresenter::forEmail() --}}
@props(['o'])
@php
  $h2 = 'margin:28px 0 8px;font-size:17px;line-height:1.3;font-weight:700;color:#5a192c;';
  $table = 'width:100%;border-collapse:collapse;font-size:15px;line-height:1.5;color:#43373c;';
  $line = 'border-bottom:1px solid #e3dcdf;';
  $col = 'width:50%;vertical-align:top;font-size:15px;line-height:1.5;color:#43373c;';
  $images = array_filter(array_column($o['items'], 'image')) !== [];
@endphp
<h2 style="{{ $h2 }}">Order details</h2>
<x-emails.rows :rows="[
  'Order number' => $o['number'],
  'Order date' => $o['placedAt'],
  'Delivery or pickup' => $o['whenTitle'],
  'Requested time' => $o['requested'],
]" />

<h2 style="{{ $h2 }}">Products</h2>
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="{{ $table }}">
@foreach ($o['items'] as $item)
<tr>
@if ($images)
<td width="76" style="width:76px;padding:12px 12px 12px 0;{{ $line }}vertical-align:top;">@if ($item['image'])<img src="{{ $item['image'] }}" width="64" height="64" alt="" style="display:block;width:64px;height:64px;border:0;">@endif</td>
@endif
<td style="padding:12px 12px 12px 0;{{ $line }}vertical-align:top;"><strong style="color:#21161b;">{{ $item['name'] }}</strong>@if ($item['size'])<br>{{ $item['size'] }}@endif<br>Quantity: {{ $item['quantity'] }}<br>Price: {{ $item['unitPrice'] }}<br><span style="color:#5e5257;">Tax: {{ $item['tax'] }}@if (! empty($item['taxRate'])) ({{ $item['taxRate'] }})@endif</span></td>
<td align="right" style="padding:12px 0;{{ $line }}vertical-align:top;text-align:right;white-space:nowrap;"><strong style="color:#21161b;">{{ $item['total'] }}</strong></td>
</tr>
@endforeach
</table>
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="{{ $table }}margin-top:8px;">
<tr><td style="padding:6px 0;">Subtotal</td><td align="right" style="padding:6px 0;text-align:right;">{{ $o['subtotal'] }}</td></tr>
@foreach ($o['promos'] as $promo)
<tr><td style="padding:6px 0;">Promo{{ $promo['code'] ? ' ('.$promo['code'].')' : '' }}</td><td align="right" style="padding:6px 0;text-align:right;color:#15803d;">{{ $promo['discount'] }}</td></tr>
@endforeach
@if ($o['delivery'])
<tr><td style="padding:6px 0;">Delivery</td><td align="right" style="padding:6px 0;text-align:right;">{{ $o['fee'] }}</td></tr>
@endif
<tr><td style="padding:6px 0;">Tax ({{ $o['taxRate'] }})</td><td align="right" style="padding:6px 0;text-align:right;">{{ $o['tax'] }}</td></tr>
@if (! empty($o['tip']))
<tr><td style="padding:6px 0;">{{ $o['tip']['label'] }}</td><td align="right" style="padding:6px 0;text-align:right;">{{ $o['tip']['amount'] }}</td></tr>
@endif
<tr><td style="padding:10px 0;border-top:2px solid #5a192c;font-size:17px;font-weight:700;color:#21161b;">Total</td><td align="right" style="padding:10px 0;border-top:2px solid #5a192c;text-align:right;font-size:17px;font-weight:700;color:#21161b;">{{ $o['total'] }}</td></tr>
</table>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="{{ $table }}">
<tr>
<td class="email-col" width="50%" style="{{ $col }}padding-right:12px;">
<h2 style="{{ $h2 }}">{{ $o['delivery'] ? 'Delivery address' : 'Pickup location' }}</h2>
@if ($o['delivery'] && $o['shipping'])
{!! implode('<br>', array_map('e', $o['shipping'])) !!}
@if ($o['instructions'])<br>Instructions: {{ $o['instructions'] }}@endif
@else
{{ $o['where'] }}
@endif
</td>
<td class="email-col" width="50%" style="{{ $col }}padding-left:12px;">
<h2 style="{{ $h2 }}">Billing address</h2>
@if ($o['billing'])
{!! implode('<br>', array_map('e', $o['billing'])) !!}
@else
No billing address was needed for this order.
@endif
</td>
</tr>
<tr>
<td class="email-col" width="50%" style="{{ $col }}padding-right:12px;">
<h2 style="{{ $h2 }}">Customer</h2>
{{ $o['contact'] }}<br>{{ $o['email'] }}<br>{{ $o['phone'] }}
</td>
<td class="email-col" width="50%" style="{{ $col }}padding-left:12px;">
<h2 style="{{ $h2 }}">Payment</h2>
@forelse ($o['payments'] as $payment)
Method: {{ $payment['method'] }}<br>Status: <strong>{{ $payment['status'] }}</strong>@unless ($loop->last)<br>@endunless

@empty
No payment is recorded for this order.
@endforelse
</td>
</tr>
</table>
@if ($o['notes'])
<h2 style="{{ $h2 }}">Order notes</h2>
<p style="margin:0;">{{ $o['notes'] }}</p>
@endif
