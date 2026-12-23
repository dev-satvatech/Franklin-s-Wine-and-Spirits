{{-- Master layout of every email: <x-emails.layout title="...">content</x-emails.layout>. Table layout and inline styles, because
     mail apps ignore most CSS; the <style> block only adds what phones and Outlook need. Colours are those of styles.css. See docs/emails.md. --}}
@props(['title'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>{{ $title }}</title>
<!--[if mso]><style>body, table, td, th, p, a, h1, h2 { font-family: Arial, sans-serif !important; }</style><![endif]-->
<style>
@media only screen and (max-width: 480px) {
  .email-pad { padding-left: 20px !important; padding-right: 20px !important; }
  .email-outer { padding: 0 !important; }
  .email-col { display: block !important; width: 100% !important; padding-left: 0 !important; padding-right: 0 !important; }
  .email-links a { display: block !important; padding: 12px 0 !important; }
  .email-links span { display: none !important; }
}
</style>
</head>
<body style="margin:0;padding:0;background-color:#fbf9fa;-webkit-text-size-adjust:100%;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#fbf9fa" style="background-color:#fbf9fa;">
<tr>
<td class="email-outer" align="center" style="padding:24px 12px;">
<!--[if mso]><table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;margin:0 auto;font-family:Inter,-apple-system,'Segoe UI',Roboto,Arial,sans-serif;">
<x-emails.header />
<tr>
<td class="email-pad" bgcolor="#f3eff0" align="center" style="padding:24px 32px;background-color:#f3eff0;">
<h1 style="margin:0;font-size:22px;line-height:1.3;font-weight:700;color:#5a192c;">{{ $title }}</h1>
</td>
</tr>
<tr>
<td class="email-pad email-content" bgcolor="#ffffff" style="padding:28px 32px 32px;background-color:#ffffff;font-size:16px;line-height:1.5;color:#43373c;word-break:break-word;">
{{ $slot }}
</td>
</tr>
<x-emails.footer />
</table>
<!--[if mso]></td></tr></table><![endif]-->
</td>
</tr>
</table>
</body>
</html>
