{{-- Status message and error summary at the top of an account form. Errors link to their fields. --}}
@if (session('status'))
  <div class="notice" role="status">
    <p>{{ session('status') }}</p>
  </div>
@endif

@if ($errors->any())
  <div class="error-summary" role="alert" tabindex="-1" data-autofocus>
    <h2 class="error-summary__title">Please check these details</h2>
    <ul class="error-summary__list" role="list">
      @foreach ($errors->keys() as $field)
        <li><a href="#{{ $fieldIds[$field] ?? str_replace('_', '-', $field) }}">{{ $errors->first($field) }}</a></li>
      @endforeach
    </ul>
  </div>
@endif
