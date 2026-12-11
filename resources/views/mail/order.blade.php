@php $site = \App\Models\Setting::get('site_name'); @endphp
<!DOCTYPE html>
<html lang="en-IN">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Order {{ $order->number }}</title></head>
<body style="margin:0;background:#fdf6f8;font-family:Arial,Helvetica,sans-serif;color:#2b1a21">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fdf6f8;padding:24px 12px">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden">
    <tr><td style="background:#931c45;padding:24px;color:#ffffff">
        <p style="margin:0;font-size:13px;letter-spacing:2px;text-transform:uppercase;opacity:.8">{{ $site }}</p>
        <h1 style="margin:8px 0 0;font-size:22px">{{ $forOwner ? 'New paid order' : 'Thank you, '.$order->customer_name.'!' }}</h1>
        <p style="margin:6px 0 0;font-size:14px;opacity:.9">Order {{ $order->number }} · ₹{{ number_format((float) $order->total, 2) }} paid</p>
    </td></tr>
    <tr><td style="padding:24px">
        @unless ($forOwner)
            <p style="margin:0 0 16px;font-size:15px;line-height:1.5">We have received your payment and will pack your order soon. We'll email you again when it ships.</p>
        @endunless
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px">
            @foreach ($order->items as $item)
                <tr>
                    <td style="padding:8px 0;border-bottom:1px solid #f3e3ea">{{ $item->name }}<br><span style="color:#7a6670;font-size:12px">Size {{ $item->size }} · Qty {{ $item->quantity }}</span></td>
                    <td align="right" style="padding:8px 0;border-bottom:1px solid #f3e3ea;white-space:nowrap">₹{{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
            <tr><td style="padding:8px 0;color:#7a6670">Delivery</td><td align="right" style="padding:8px 0">{{ (float) $order->shipping > 0 ? '₹'.number_format((float) $order->shipping, 2) : 'Free' }}</td></tr>
            <tr><td style="padding:8px 0;font-weight:bold">Total paid</td><td align="right" style="padding:8px 0;font-weight:bold">₹{{ number_format((float) $order->total, 2) }}</td></tr>
        </table>
        <p style="margin:20px 0 4px;font-size:13px;color:#7a6670">Delivering to</p>
        <p style="margin:0;font-size:14px;line-height:1.5">{{ $order->customer_name }}<br>{{ $order->fullAddress() }}<br>{{ $order->phone }}</p>
        <p style="margin:24px 0 0">
            @if ($forOwner)
                <a href="{{ route('admin.orders.show', $order) }}" style="display:inline-block;background:#931c45;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:999px;font-weight:bold;font-size:14px">Open the order</a>
            @else
                <a href="{{ $order->customerUrl() }}" style="display:inline-block;background:#931c45;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:999px;font-weight:bold;font-size:14px">View your order</a>
            @endif
        </p>
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
