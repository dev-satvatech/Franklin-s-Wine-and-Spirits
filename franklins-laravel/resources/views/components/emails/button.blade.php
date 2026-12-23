{{-- <x-emails.button :url="$url">Words</x-emails.button>. The colour and padding sit on the cell too, so Outlook shows a full button. --}}
@props(['url'])
<table role="presentation" align="center" cellpadding="0" cellspacing="0" border="0" style="margin:24px auto;">
<tr>
<td align="center" bgcolor="#5a192c" style="background-color:#5a192c;border-radius:8px;mso-padding-alt:14px 28px;">
<a href="{{ $url }}" target="_blank" rel="noopener" style="display:inline-block;padding:14px 28px;font-size:16px;line-height:1.25;font-weight:700;color:#ffffff;text-decoration:none;">{{ $slot }}</a>
</td>
</tr>
</table>
