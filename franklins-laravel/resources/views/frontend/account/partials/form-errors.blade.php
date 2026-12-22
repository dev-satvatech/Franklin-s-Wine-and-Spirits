{{-- Messages for one form. account.js shows its messages in the same place. $bag: the form request's error bag; $prefix: field ID prefix. --}}
@php($list = $errors->getBag($bag))
<div data-form-messages>
  @if ($list->any())
    <div class="error-summary" role="alert" tabindex="-1" data-autofocus>
      <h3 class="error-summary__title">Please check these details</h3>
      <ul class="error-summary__list" role="list">
        @foreach ($list->keys() as $field)
          <li><a href="#{{ ($prefix ?? '').str_replace('_', '-', $field) }}">{{ $list->first($field) }}</a></li>
        @endforeach
      </ul>
    </div>
  @endif
</div>
