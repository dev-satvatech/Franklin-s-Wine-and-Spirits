{{-- Every email. $title; $body: finished HTML from App\Services\Emails\EmailTemplates; $link: label and url written out below the text, or null. --}}
<x-emails.layout :title="$title">
{!! $body !!}
@if ($link)
<p style="margin:24px 0 0;padding-top:16px;border-top:1px solid #e3dcdf;font-size:14px;line-height:1.5;color:#5e5257;">If you're having trouble clicking the "{{ $link['label'] }}" button, copy and paste the URL below into your web browser: <a href="{{ $link['url'] }}" style="color:#5a192c;word-break:break-all;">{{ $link['url'] }}</a></p>
@endif
</x-emails.layout>
