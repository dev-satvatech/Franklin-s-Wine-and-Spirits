{{-- The result of the last button pressed. --}}
@if (session('status'))
  <p class="flash" role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
  <p class="flash flash--error" role="alert">{{ $errors->first() }}</p>
@endif
