{{-- New event enquiry for the store (App\Mail\EventEnquiryReceived). Same plain, inline-styled look as the order email. --}}
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>New event enquiry</title></head>
<body style="margin:0;padding:24px;background:#f7f4f2;font-family:Arial,Helvetica,sans-serif;color:#1d1a1b;">
  <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:8px;padding:24px;">
    <h1 style="font-size:20px;margin:0 0 8px;">New event enquiry</h1>
    <p style="margin:0 0 16px;">Sent from the Weddings, Parties &amp; Events page. Reply to this email to answer {{ $enquiry->event_enquiry_first_name }}.</p>

    <table style="width:100%;border-collapse:collapse;font-size:14px;">
      @foreach ($rows as $label => $value)
        <tr>
          <th scope="row" style="padding:6px 12px 6px 0;border-bottom:1px solid #eee;text-align:left;vertical-align:top;font-weight:normal;color:#6b6466;white-space:nowrap;">{{ $label }}</th>
          <td style="padding:6px 0;border-bottom:1px solid #eee;">{{ $value }}</td>
        </tr>
      @endforeach
    </table>

    @if ($enquiry->event_enquiry_details)
      <p style="margin:16px 0 4px;"><strong>Anything else</strong></p>
      <p style="margin:0;">{!! nl2br(e($enquiry->event_enquiry_details)) !!}</p>
    @endif
  </div>
</body>
</html>
