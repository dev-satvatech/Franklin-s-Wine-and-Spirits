{{-- A note for the customer, with the details of their inquiry or claim (App\Mail\InquiryNoteMail). --}}
<x-emails.layout :title="$heading">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
    <tr>
      <td align="center" bgcolor="#5a192c" style="padding:16px;background-color:#5a192c;border-radius:8px;font-size:14px;line-height:1.4;color:#f3eff0;">Status<br><strong style="font-size:22px;line-height:1.3;color:#ffffff;">{{ $status->customerLabel() }}</strong></td>
    </tr>
  </table>

  <p style="margin:0 0 4px;"><strong>{{ $note->isFromCustomer() ? 'Your note' : 'Note from '.config('store.name') }}</strong></p>
  <p style="margin:0 0 24px;">{!! nl2br(e($note->inquiry_note_body)) !!}</p>

  @if ($outcome)
    <p style="margin:0 0 4px;"><strong>{{ $status === \App\Enums\InquiryStatus::Rejected ? 'Why we rejected it' : 'How we resolved it' }}</strong></p>
    <p style="margin:0 0 24px;">{!! nl2br(e($outcome)) !!}</p>
  @endif

  <p style="margin:0 0 4px;"><strong>What you sent us</strong></p>
  <x-emails.rows :rows="$rows" />

  @if ($customerMessage)
    <p style="margin:16px 0 4px;"><strong>{{ $messageLabel }}</strong></p>
    <p style="margin:0;">{!! nl2br(e($customerMessage)) !!}</p>
  @endif

  @if ($url)
    <x-emails.button :url="$url">View your claim</x-emails.button>
  @endif

  <p style="margin:28px 0 0;">Questions? Call us at {{ config('store.phone') }}.</p>
</x-emails.layout>
