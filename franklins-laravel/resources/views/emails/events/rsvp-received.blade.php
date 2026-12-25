{{-- A new or cancelled RSVP, for the store (App\Mail\EventRsvpReceived). --}}
<x-emails.layout :title="$title">
  <p style="margin:0 0 16px;">Reply to this email to write to {{ $rows['Name'] }}.</p>

  <x-emails.rows :rows="$rows" />

  <x-emails.button :url="$url">Open the guest list</x-emails.button>
</x-emails.layout>
