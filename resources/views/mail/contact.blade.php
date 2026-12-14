@php $site = \App\Models\Setting::get('site_name'); @endphp
<!DOCTYPE html>
<html lang="en-IN">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Website enquiry</title></head>
<body style="margin:0;background:#fdf6f8;font-family:Arial,Helvetica,sans-serif;color:#2b1a21">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fdf6f8;padding:24px 12px">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden">
    <tr><td style="background:#102070;padding:24px;color:#ffffff">
        <p style="margin:0;font-size:13px;letter-spacing:2px;text-transform:uppercase;opacity:.8">{{ $site }}</p>
        <h1 style="margin:8px 0 0;font-size:22px">New website enquiry</h1>
        <p style="margin:6px 0 0;font-size:14px;opacity:.9">From the Contact Us page · {{ now()->format('j M Y, g:i A') }}</p>
    </td></tr>
    <tr><td style="padding:24px">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px">
            <tr><td style="padding:8px 0;border-bottom:1px solid #f3e3ea;color:#5d6478;width:90px">Name</td><td style="padding:8px 0;border-bottom:1px solid #f3e3ea">{{ $enquiry['name'] }}</td></tr>
            <tr><td style="padding:8px 0;border-bottom:1px solid #f3e3ea;color:#5d6478">Email</td><td style="padding:8px 0;border-bottom:1px solid #f3e3ea"><a href="mailto:{{ $enquiry['email'] }}" style="color:#102070">{{ $enquiry['email'] }}</a></td></tr>
            @if (! empty($enquiry['phone']))
                <tr><td style="padding:8px 0;border-bottom:1px solid #f3e3ea;color:#5d6478">Phone</td><td style="padding:8px 0;border-bottom:1px solid #f3e3ea"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $enquiry['phone']) }}" style="color:#102070">{{ $enquiry['phone'] }}</a></td></tr>
            @endif
            @if (! empty($enquiry['subject']))
                <tr><td style="padding:8px 0;border-bottom:1px solid #f3e3ea;color:#5d6478">Subject</td><td style="padding:8px 0;border-bottom:1px solid #f3e3ea">{{ $enquiry['subject'] }}</td></tr>
            @endif
        </table>
        <p style="margin:20px 0 6px;font-size:13px;color:#5d6478">Message</p>
        <div style="margin:0;font-size:15px;line-height:1.6;white-space:pre-line;background:#fdf6f8;border-radius:12px;padding:14px 16px">{{ $enquiry['message'] }}</div>
        <p style="margin:20px 0 0;font-size:13px;color:#5d6478">Just reply to this email to answer {{ $enquiry['name'] }} directly.</p>
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
