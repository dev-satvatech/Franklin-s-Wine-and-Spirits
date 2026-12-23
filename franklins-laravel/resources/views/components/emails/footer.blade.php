{{-- Bottom of every email, in the colours of the website's footer. $store: the details from the Settings page (AppServiceProvider). --}}
<tr>
<td class="email-pad" align="center" bgcolor="#21161b" style="padding:24px 32px 28px;background-color:#21161b;font-size:14px;line-height:1.5;color:#c9bcc2;">
{{-- Only the platforms with a link, like the website's footer. --}}
@if ($store['social'])
<table role="presentation" align="center" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto 12px;">
<tr>
@foreach ($store['social'] as $platform)
<td style="padding:0 2px;"><a href="{{ $platform['url'] }}" target="_blank" style="font-size:12px;color:#ffffff;"><img src="{{ asset('assets/img/email/'.$platform['name'].'.png') }}" width="44" height="44" alt="{{ $platform['label'] }}" style="display:block;width:44px;height:44px;border:0;"></a></td>
@endforeach
</tr>
</table>
@endif
<p class="email-links" style="margin:0 0 16px;font-size:14px;line-height:1.5;color:#c9bcc2;">
@foreach (['terms-and-conditions' => 'Terms and Conditions', 'privacy-policy' => 'Privacy Policy', 'return-and-refund-policy' => 'Return and Refund Policy'] as $slug => $label)
<a href="{{ route('policy', $slug) }}" target="_blank" style="color:#ffffff;text-decoration:underline;white-space:nowrap;">{{ $label }}</a>@unless ($loop->last)<span>&nbsp;&nbsp;|&nbsp; </span>@endunless

@endforeach
</p>
<p style="margin:0 0 4px;font-size:14px;line-height:1.5;color:#c9bcc2;">&copy; {{ now(\App\Services\Settings\StoreSettings::timezone())->year }} {{ $store['name'] }}. All rights reserved.</p>
<p style="margin:0;font-size:14px;line-height:1.5;color:#c9bcc2;">{{ $store['name'] }} &middot; <a href="{{ url('/') }}" target="_blank" style="color:#ffffff;text-decoration:underline;">{{ preg_replace('#^https?://#', '', url('/')) }}</a></p>
</td>
</tr>
