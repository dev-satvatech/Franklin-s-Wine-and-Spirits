{{-- How far a message is. admin-sms.js fills it in while sending. $progress: SmsSender::progress(), or null before there is a message. --}}
<div class="sms-progress" data-sms-progress tabindex="-1" @unless ($progress) hidden @endunless>
  <strong data-progress-title>{{ $progress && $progress['waiting'] + $progress['sending'] > 0 ? 'Not finished' : 'Finished' }}</strong>
  <progress max="{{ $progress['total'] ?? 1 }}" value="{{ $progress ? $progress['total'] - $progress['waiting'] - $progress['sending'] : 0 }}" aria-label="Numbers done"></progress>
  <dl class="sms-counts">
    @foreach (['total' => 'Recipients', 'sent' => 'Sent', 'delivered' => 'Delivered', 'failed' => 'Failed', 'skipped' => 'Skipped', 'waiting' => 'Waiting'] as $key => $label)
      <div><dt>{{ $label }}</dt><dd data-progress="{{ $key }}">{{ number_format($progress[$key] ?? 0) }}</dd></div>
    @endforeach
  </dl>
  <p class="settings-hint" data-progress-note>“Sent” means the SMS provider accepted the message. “Delivered” means it reached the phone; those reports come in later, and not from every provider.</p>
</div>
