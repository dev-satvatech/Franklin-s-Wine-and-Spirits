{{-- New event enquiry for the store (App\Mail\EventEnquiryReceived). --}}
<x-emails.layout title="New event enquiry">
  <p style="margin:0 0 16px;">Sent from the Weddings, Parties &amp; Events page. Reply to this email to answer {{ $enquiry->event_enquiry_first_name }}.</p>

  <x-emails.rows :rows="$rows" />

  @if ($enquiry->event_enquiry_details)
    <p style="margin:16px 0 4px;"><strong>Anything else</strong></p>
    <p style="margin:0;">{!! nl2br(e($enquiry->event_enquiry_details)) !!}</p>
  @endif
</x-emails.layout>
