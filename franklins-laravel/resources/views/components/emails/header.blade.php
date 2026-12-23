{{-- Top of every email: the logo. A PNG on white, because mail apps don't show WebP or SVG and some darken what is behind a see-through image. --}}
<tr>
<td class="email-pad" align="center" bgcolor="#ffffff" style="padding:24px 32px;background-color:#ffffff;">
<a href="{{ url('/') }}" target="_blank" style="font-size:22px;font-weight:700;color:#5a192c;text-decoration:none;"><img src="{{ asset('assets/img/email/logo.png') }}" width="200" height="70" alt="{{ $store['name'] }}" style="display:block;width:200px;height:70px;border:0;"></a>
</td>
</tr>
