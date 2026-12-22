@foreach ($o['notes'] as $note)
  <div class="note-box">
    <x-backend.icon name="message" />
    <span><strong>From the customer:</strong> {{ $note }}</span>
  </div>
@endforeach
