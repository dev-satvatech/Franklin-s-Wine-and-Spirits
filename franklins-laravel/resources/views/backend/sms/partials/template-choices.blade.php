{{-- The options of the Send SMS card's "Template" list. admin-sms.js puts data-body in the message box. --}}
<option value="">No template</option>
@foreach ($templateChoices as $template)
  <option value="{{ $template->getKey() }}" data-body="{{ $template->sms_template_body }}">{{ $template->sms_template_title }}</option>
@endforeach
