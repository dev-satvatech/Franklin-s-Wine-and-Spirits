{{-- An event's details for a guest (App\Mail\EventRsvpConfirmed and EventRsvpUpdated). --}}
<x-emails.layout :title="$title">
  <p style="margin:0 0 16px;">{{ $words }}</p>

  <x-emails.rows :rows="$rows" />

  @if ($cancelled)
    <p style="margin:28px 0 0;">Questions? Call us at {{ config('store.phone') }}.</p>
  @else
    <p style="margin:16px 0 0;">You must be 21 or older.</p>
    <x-emails.button :url="$eventUrl">See the event</x-emails.button>
    <p style="margin:0;">@if ($cancelUrl)Can’t make it? <a href="{{ $cancelUrl }}" style="color:#5a192c;">Cancel your booking</a> by {{ $cancelUntil }} so someone else can come. Questions? Call us at {{ config('store.phone') }}.@else{{ 'Can’t make it, or questions? Call us at '.config('store.phone').'.' }}@endif</p>
  @endif
</x-emails.layout>
