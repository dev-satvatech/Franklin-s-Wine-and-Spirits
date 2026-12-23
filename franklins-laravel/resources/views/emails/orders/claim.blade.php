{{-- New delivery or shipping claim for the store (App\Mail\DeliveryClaimReceived). --}}
<x-emails.layout title="New delivery or shipping claim">
  <p style="margin:0 0 16px;">Sent from the Delivery &amp; Shipping Claims page. Check the order number and customer before you act on it. Reply to this email to answer the customer.</p>

  <x-emails.rows :rows="$rows" />

  <p style="margin:16px 0 4px;"><strong>Reason for Request</strong></p>
  <p style="margin:0;">{!! nl2br(e($claim->delivery_claim_reason)) !!}</p>
</x-emails.layout>
