@php $site = \App\Models\Setting::get('site_name'); $reset = $purpose === 'reset'; @endphp
<!DOCTYPE html>
<html lang="en-IN">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Your code</title></head>
<body style="margin:0;background:#fbf8f1;font-family:Arial,Helvetica,sans-serif;color:#0b1633">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fbf8f1;padding:24px 12px">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:16px;overflow:hidden">
    <tr><td style="background:#0e1a3a;padding:24px;color:#ffffff;border-bottom:3px solid #c9a95e">
        <p style="margin:0;font-size:13px;letter-spacing:2px;text-transform:uppercase;opacity:.8">{{ $site }}</p>
        <h1 style="margin:8px 0 0;font-size:22px">{{ $reset ? 'Reset your password' : 'Verify your email' }}</h1>
    </td></tr>
    <tr><td style="padding:24px;font-size:15px;line-height:1.6">
        <p style="margin:0 0 12px">Hi {{ $name }},</p>
        <p style="margin:0 0 16px">{{ $reset ? 'Use this code to set a new password:' : 'Use this code to finish creating your account:' }}</p>
        <p style="margin:0 0 16px;text-align:center"><span style="display:inline-block;background:#fbf8f1;border:2px solid #c9a95e;border-radius:12px;padding:12px 24px;font-size:30px;font-weight:bold;letter-spacing:8px;color:#0e1a3a">{{ $code }}</span></p>
        <p style="margin:0 0 8px;color:#5e6577;font-size:13px">The code expires in {{ \App\Services\Account\OtpService::TTL_MINUTES }} minutes. Never share it with anyone, including our staff.</p>
        <p style="margin:0;color:#5e6577;font-size:13px">Didn't ask for this? You can ignore this email.</p>
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
