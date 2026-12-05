<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Confirmation #{{ $order->order_number }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f6f5f2;font-family:Arial,Helvetica,sans-serif;color:#1c1c1c;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:28px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:580px;background-color:#ffffff;border:1px solid #e5e5e5;">
                    <!-- Header -->
                    <tr>
                        <td style="background-color:#1c1c1c;padding:24px;text-align:center;">
                            <div style="font-size:18px;font-weight:700;letter-spacing:4px;color:#ffffff;text-transform:uppercase;">
                                MOUTOSHI HANDBAG
                            </div>
                            <div style="font-size:11px;letter-spacing:2px;color:#c9a66b;text-transform:uppercase;margin-top:4px;">
                                ORDER CONFIRMATION • HANDBAG HAVEN BANGLADESH
                            </div>
                        </td>
                    </tr>

                    <!-- Greeting -->
                    <tr>
                        <td style="padding:28px 28px 16px;">
                            <p style="margin:0 0 8px;font-size:12px;font-weight:700;color:#c9a66b;letter-spacing:1.5px;text-transform:uppercase;">
                                Thank You For Your Order!
                            </p>
                            <h1 style="margin:0 0 12px;font-size:22px;color:#1c1c1c;">
                                Order #{{ $order->order_number }} Confirmed
                            </h1>
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#525252;">
                                Hi <strong>{{ $order->customer_name }}</strong>, we have received your order! Our team will contact you shortly on <strong>{{ $order->customer_phone }}</strong> before dispatch.
                            </p>
                        </td>
                    </tr>

                    <!-- Order Items -->
                    <tr>
                        <td style="padding:8px 28px 16px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;border-top:1px solid #e5e5e5;">
                                <thead>
                                    <tr>
                                        <th align="left" style="padding:10px 0;font-size:11px;text-transform:uppercase;color:#737373;border-bottom:1px solid #e5e5e5;">Item</th>
                                        <th align="center" style="padding:10px 0;font-size:11px;text-transform:uppercase;color:#737373;border-bottom:1px solid #e5e5e5;">Qty</th>
                                        <th align="right" style="padding:10px 0;font-size:11px;text-transform:uppercase;color:#737373;border-bottom:1px solid #e5e5e5;">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($order->items as $item)
                                        <tr>
                                            <td style="padding:10px 0;font-size:13px;color:#1c1c1c;border-bottom:1px solid #f0f0f0;">
                                                <strong>{{ $item->product_name }}</strong>
                                                @if($item->variant_name)
                                                    <div style="font-size:11px;color:#737373;">Color: {{ $item->variant_name }}</div>
                                                @endif
                                            </td>
                                            <td align="center" style="padding:10px 0;font-size:13px;color:#525252;border-bottom:1px solid #f0f0f0;">
                                                {{ $item->quantity }}
                                            </td>
                                            <td align="right" style="padding:10px 0;font-size:13px;font-weight:700;color:#1c1c1c;border-bottom:1px solid #f0f0f0;">
                                                ৳ {{ number_format((float) $item->total, 0) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            <!-- Totals -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-top:14px;">
                                <tr>
                                    <td style="padding:4px 0;font-size:12px;color:#525252;">Subtotal</td>
                                    <td align="right" style="padding:4px 0;font-size:12px;color:#1c1c1c;">৳ {{ number_format((float) $order->subtotal, 0) }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:4px 0;font-size:12px;color:#525252;">Delivery Charge ({{ $order->city_zone === 'inside_dhaka' ? 'Inside Dhaka' : 'Outside Dhaka' }})</td>
                                    <td align="right" style="padding:4px 0;font-size:12px;color:#1c1c1c;">৳ {{ number_format((float) $order->delivery_charge, 0) }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0 0;font-size:15px;font-weight:800;color:#1c1c1c;border-top:1px solid #e5e5e5;">Total Payable</td>
                                    <td align="right" style="padding:10px 0 0;font-size:15px;font-weight:800;color:#1c1c1c;border-top:1px solid #e5e5e5;">৳ {{ number_format((float) $order->total, 0) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Shipping Details -->
                    <tr>
                        <td style="padding:12px 28px 24px;">
                            <div style="background-color:#faf8f5;border:1px solid #eceae4;padding:14px 16px;font-size:12px;line-height:1.6;color:#404040;">
                                <strong style="text-transform:uppercase;color:#1c1c1c;font-size:11px;display:block;margin-bottom:4px;">Delivery Details</strong>
                                <div><strong>Address:</strong> {{ $order->delivery_address }}</div>
                                <div><strong>Phone:</strong> {{ $order->customer_phone }}</div>
                                <div><strong>Payment:</strong> {{ strtoupper(str_replace('_', ' ', (string) $order->payment_method)) }}</div>
                            </div>

                            <div style="text-align:center;margin-top:22px;">
                                <a href="{{ route('order.track', ['order_number' => $order->order_number, 'phone' => $order->customer_phone]) }}"
                                   style="display:inline-block;background-color:#1c1c1c;color:#ffffff;text-decoration:none;font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase;padding:13px 28px;">
                                    TRACK YOUR ORDER
                                </a>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#faf8f5;padding:16px 24px;text-align:center;border-top:1px solid #ececec;font-size:11px;color:#737373;">
                            Need help? Call {{ \App\Models\Setting::get('phone', '+880 1711-000000') }} • © {{ date('Y') }} Moutoshi Handbag Bangladesh
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
