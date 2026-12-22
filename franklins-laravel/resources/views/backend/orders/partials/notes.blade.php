@foreach ($o['notes'] as $note)
  <div class="note-box">
    <x-backend.icon name="message" />
    <span><strong>Customer note:</strong> {{ $note }}</span>
  </div>
@endforeach
