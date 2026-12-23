{{-- Label and value table of the emails to the store. $rows: label => value. --}}
@props(['rows'])
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:collapse;font-size:15px;line-height:1.5;color:#43373c;">
@foreach ($rows as $label => $value)
<tr>
<th scope="row" width="38%" style="padding:8px 12px 8px 0;border-bottom:1px solid #e3dcdf;text-align:left;vertical-align:top;font-weight:normal;color:#5e5257;">{{ $label }}</th>
<td style="padding:8px 0;border-bottom:1px solid #e3dcdf;vertical-align:top;">{{ $value }}</td>
</tr>
@endforeach
</table>
