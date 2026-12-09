<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Order #{{ $order->order_number }}</title>
</head>
<body style="margin:0;padding:24px;background-color:#f4f4f5;font-family:Arial,Helvetica,sans-serif;color:#18181b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e4e4e7;border-radius:8px;overflow:hidden;">
        <tr>
            <td style="background:#18181b;padding:20px 24px;color:#ffffff;">
                <p style="margin:0;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#d4b073;font-weight:bold;">MOUTOSHI HANDBAG • NEW ORDER ALERT</p>
                <h1 style="margin:6px 0 0;font-size:20px;font-weight:700;">Order #{{ $order->order_number }} — ৳{{ number_format((float) $order->total, 0) }}</h1>
            </td>
        </tr>
        <tr>
            <td style="padding:22px 24px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-bottom:18px;font-size:13px;line-height:1.6;">
                    <tr>
                        <td style="padding:4px 0;color:#71717a;width:130px;">Customer:</td>
                        <td style="padding:4px 0;font-weight:700;color:#18181b;">{{ $order->customer_name }}</td>
                    </tr>
                    <tr>
                        <td style="padding:4px 0;color:#71717a;">Phone:</td>
                        <td style="padding:4px 0;font-weight:700;"><a href="tel:{{ $order->customer_phone }}" style="color:#1d4ed8;text-decoration:none;">{{ $order->customer_phone }}</a></td>
                    </tr>
                    @if($order->customer_email)
                        <tr>
                            <td style="padding:4px 0;color:#71717a;">Email:</td>
                            <td style="padding:4px 0;">{{ $order->customer_email }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td style="padding:4px 0;color:#71717a;">Address:</td>
                        <td style="padding:4px 0;">{{ $order->delivery_address }} ({{ $order->city_zone === 'inside_dhaka' ? 'Inside Dhaka' : 'Outside Dhaka' }})</td>
                    </tr>
                    <tr>
                        <td style="padding:4px 0;color:#71717a;">Payment:</td>
                        <td style="padding:4px 0;text-transform:uppercase;font-weight:600;">{{ str_replace('_', ' ', $order->payment_method) }}</td>
                    </tr>
                    @if($order->notes)
                        <tr>
                            <td style="padding:4px 0;color:#71717a;">Notes:</td>
                            <td style="padding:4px 0;color:#b45309;">{{ $order->notes }}</td>
                        </tr>
                    @endif
                </table>

                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;border-top:1px solid #e4e4e7;border-bottom:1px solid #e4e4e7;font-size:13px;">
                    <thead>
                        <tr style="background:#fafafa;color:#71717a;font-size:11px;text-transform:uppercase;">
                            <th align="left" style="padding:10px 8px;">Item</th>
                            <th align="center" style="padding:10px 8px;">Qty</th>
                            <th align="right" style="padding:10px 8px;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr style="border-top:1px solid #f4f4f5;">
                                <td style="padding:10px 8px;color:#18181b;">
                                    <strong>{{ $item->product_name }}</strong>
                                    @if($item->variant_name)
                                        <span style="color:#71717a;font-size:12px;">({{ $item->variant_name }})</span>
                                    @endif
                                </td>
                                <td align="center" style="padding:10px 8px;">{{ $item->quantity }}</td>
                                <td align="right" style="padding:10px 8px;font-weight:600;">৳{{ number_format((float) $item->total, 0) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-top:14px;font-size:13px;">
                    <tr>
                        <td style="padding:3px 0;color:#71717a;">Subtotal:</td>
                        <td align="right" style="padding:3px 0;">৳{{ number_format((float) $order->subtotal, 0) }}</td>
                    </tr>
                    <tr>
                        <td style="padding:3px 0;color:#71717a;">Delivery Charge:</td>
                        <td align="right" style="padding:3px 0;">৳{{ number_format((float) $order->delivery_charge, 0) }}</td>
                    </tr>
                    @if((float) $order->discount > 0)
                        <tr>
                            <td style="padding:3px 0;color:#047857;">Discount{{ $order->coupon_code ? " ({$order->coupon_code})" : '' }}:</td>
                            <td align="right" style="padding:3px 0;color:#047857;">-৳{{ number_format((float) $order->discount, 0) }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td style="padding:8px 0 0;font-size:15px;font-weight:700;border-top:1px solid #e4e4e7;">Total Payable:</td>
                        <td align="right" style="padding:8px 0 0;font-size:15px;font-weight:700;border-top:1px solid #e4e4e7;">৳{{ number_format((float) $order->total, 0) }}</td>
                    </tr>
                </table>

                <div style="margin-top:22px;text-align:center;">
                    <a href="{{ route('admin.orders.show', $order->id) }}"
                       style="display:inline-block;padding:12px 22px;background:#18181b;color:#ffffff;text-decoration:none;font-size:13px;font-weight:700;border-radius:6px;">
                        Open Order in Admin Panel →
                    </a>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
