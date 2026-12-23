{{-- Status email (App\Mail\OrderStatusChanged). --}}
<x-emails.layout :title="$o['firstName'].', '.$heading.'.'">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
    <tr>
      <td align="center" bgcolor="#5a192c" style="padding:16px;background-color:#5a192c;border-radius:8px;font-size:14px;line-height:1.4;color:#f3eff0;">Order status<br><strong style="font-size:22px;line-height:1.3;color:#ffffff;">{{ $statusLabel }}</strong></td>
    </tr>
  </table>
  <p style="margin:0 0 16px;">Order <strong>{{ $o['number'] }}</strong> at {{ config('store.name') }}.</p>
  <p style="margin:0;">{{ $text }}</p>
  @if ($pay)
    <p style="margin:16px 0 0;"><strong>To pay {{ $delivery ? 'the driver' : 'at pickup' }}:</strong> {{ $pay }} (cash or card).</p>
  @endif
  @if ($handover)
    <p style="margin:16px 0 0;">You must be 21 or older. We check a valid photo ID {{ $delivery ? 'at the door' : 'at pickup' }}.</p>
  @endif

  <x-emails.order-details :o="$o" />

  <p style="margin:28px 0 0;">Questions? Call us at {{ config('store.phone') }}.</p>
</x-emails.layout>
