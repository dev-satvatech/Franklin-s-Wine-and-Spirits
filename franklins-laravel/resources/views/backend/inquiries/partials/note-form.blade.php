{{-- A new note. $type: App\Enums\InquiryNoteType, or null on an event inquiry. $placeholder, $button; $email: the words of the email checkbox, or null for none --}}
@can($i['module'].'.manage')
@php($id = 'note'.($type ? '-'.$type->value : ''))
<form method="post" action="{{ $i['routes']['notes'] }}" class="note-form" data-ajax="note" novalidate>
  @csrf
  @if ($type)<input type="hidden" name="type" value="{{ $type->value }}">@endif
  <label for="{{ $id }}" class="sr-only">{{ $placeholder }}</label>
  <textarea id="{{ $id }}" name="note" rows="3" maxlength="2000" placeholder="{{ $placeholder }}" required>{{ old('type') === $type?->value ? old('note') : '' }}</textarea>
  @php($emailOn = app(\App\Services\Emails\EmailTemplates::class)->enabled($type ? \App\Enums\EmailTemplate::ClaimNote : \App\Enums\EmailTemplate::InquiryNote))
  <div @class(['inquiry-row', 'inquiry-row--end' => ! $email])>
    @if ($email)<label class="email-check"><input type="checkbox" name="email_customer" value="1" @disabled(! $emailOn)> {{ $emailOn ? $email : 'This email is switched off' }}</label>@endif
    <button type="submit" class="btn btn--primary">{{ $button }}</button>
  </div>
</form>
@endcan
