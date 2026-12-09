@php
    $inv = $invoiceDesign ?? \App\Services\PrintDesignService::getInvoiceDesign();
    $fontStack = \App\Services\BarcodeService::fontStack((string) ($inv['font_family'] ?? 'sans'));
    $accent = $inv['accent_color'] ?? '#1c1c1c';
    $surfaceBg = $inv['surface_bg'] ?? '#ffffff';
    $textColor = $inv['text_color'] ?? '#222222';
    $borderCss = match ($inv['border_style'] ?? 'solid') {
        'none' => 'none',
        'dashed' => '1px dashed #cbd5e1',
        default => '1px solid #e5e7eb',
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $inv['title_text'] ?? 'INVOICE' }} #{{ $order->order_number }} - {{ $inv['store_name'] ?? 'Moutoshi Handbag BD' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Jost:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: {!! $fontStack !!};
            color: {{ $textColor }};
            padding: 32px;
            font-size: {{ (int) ($inv['body_size'] ?? 13) }}px;
            line-height: 1.5;
            background: #f3f4f6;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .invoice-box {
            max-width: 800px;
            margin: auto;
            border: {{ $borderCss }};
            padding: {{ (int) ($inv['padding_px'] ?? 30) }}px;
            background: {{ $surfaceBg }};
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid {{ $accent }};
            padding-bottom: 20px;
            margin-bottom: 24px;
            gap: 16px;
        }
        .logo img {
            max-height: {{ (int) ($inv['logo_height'] ?? 48) }}px;
            object-fit: contain;
        }
        .tagline {
            font-size: 10px;
            color: #6b7280;
            letter-spacing: 2px;
            margin-top: 4px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 28px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        th {
            background: #f7f7f7;
            padding: 10px;
            text-align: left;
            text-transform: uppercase;
            font-size: 11px;
            border-bottom: 2px solid {{ $accent }};
            color: {{ $accent }};
        }
        td {
            padding: 12px 10px;
            border-bottom: 1px solid #eee;
        }
        .total-box {
            text-align: right;
            margin-top: 20px;
        }
        .total-box p {
            margin: 4px 0;
        }
        .grand-total {
            font-size: {{ max(14, (int) ($inv['body_size'] ?? 13) + 3) }}px;
            font-weight: bold;
            color: {{ $accent }};
            border-top: 2px solid {{ $accent }};
            padding-top: 8px;
            margin-top: 8px;
        }
        .print-btn {
            background: {{ $accent }};
            color: #fff;
            padding: 10px 18px;
            border: none;
            cursor: pointer;
            text-transform: uppercase;
            font-weight: bold;
            font-size: 11px;
            letter-spacing: 1px;
            margin-bottom: 20px;
            border-radius: 3px;
        }
        @media print {
            .no-print { display: none; }
            .invoice-box { border: none; padding: 0; }
            body { padding: 0; background: #fff; }
        }
    </style>
</head>
<body>

    @php
        $waService = app(\App\Services\WhatsAppNotificationService::class);
        $invoiceImgUrl = $waService->invoiceImageUrl($order);
        $waDirectUrl = $waService->buildDirectChatUrl($order);
    @endphp
    <div class="no-print" style="max-width: 800px; margin: auto; display: flex; justify-content: flex-end; gap: 10px; flex-wrap: wrap;">
        <a href="{{ route('admin.settings.index') }}#print-design-section" class="print-btn" style="background: #fff; color: #111; border: 1px solid #d1d5db; text-decoration: none; display: inline-block;">
            🎨 Customize Invoice Theme
        </a>
        @if($waDirectUrl)
            <button id="wa-copy-btn" class="print-btn" style="background: #059669;" onclick="copyInvoiceImageForWhatsApp()">
                🖼️ Copy Invoice Image &amp; Open WhatsApp
            </button>
        @endif
        <a href="{{ $invoiceImgUrl }}?download=1" class="print-btn" style="background: #374151; text-decoration: none; display: inline-block;">
            ⬇️ Download PNG
        </a>
        <button class="print-btn" onclick="window.print()">Print Packing Invoice</button>
    </div>
    <script>
        async function copyInvoiceImageForWhatsApp() {
            const btn = document.getElementById('wa-copy-btn');
            const imgUrl = @json($invoiceImgUrl);
            const waUrl = @json($waDirectUrl);
            if (btn) btn.textContent = 'Copying Invoice Image...';
            try {
                const res = await fetch(imgUrl, { credentials: 'same-origin' });
                const blob = await res.blob();
                let copied = false;
                if (navigator.clipboard && typeof ClipboardItem !== 'undefined' && window.isSecureContext) {
                    await navigator.clipboard.write([new ClipboardItem({ 'image/png': blob })]);
                    copied = true;
                }
                if (waUrl) window.open(waUrl, '_blank', 'noopener,noreferrer');
                if (btn) btn.textContent = copied ? '✓ Copied! Press Ctrl+V in WhatsApp' : '⬇️ Opened WhatsApp';
            } catch (e) {
                if (waUrl) window.open(waUrl, '_blank', 'noopener,noreferrer');
                if (btn) btn.textContent = '🖼️ Copy Invoice Image & Open WhatsApp';
            }
        }
    </script>

    <div class="invoice-box">
        <div class="header">
            <div>
                @if(! empty($inv['show_logo']))
                    <div class="logo">
                        <img src="{{ asset('assets/images/logo.png') }}" alt="{{ $inv['store_name'] ?? 'Moutoshi Handbag' }}">
                    </div>
                @else
                    <div style="font-size: 20px; font-weight: 800; color: {{ $accent }};">{{ $inv['store_name'] ?? 'Moutoshi Handbag BD' }}</div>
                @endif
                @if(! empty($inv['show_tagline']) && ! empty($inv['tagline']))
                    <div class="tagline">{{ $inv['tagline'] }}</div>
                @endif
            </div>
            <div style="text-align: left;">
                <h2 style="margin: 0; font-size: {{ (int) ($inv['title_size'] ?? 18) }}px; text-transform: uppercase; letter-spacing: 0.06em; color: {{ $accent }};">{{ $inv['title_text'] ?? 'INVOICE' }}</h2>
                <p style="margin: 2px 0 8px; color: #777; font-size: 11px;">Date: {{ $order->created_at->format('d M, Y') }}</p>
                @if(! empty($inv['show_barcode']))
                    <div style="display: inline-block; text-align: center;">
                        {!! app(\App\Services\BarcodeService::class)->renderSvg((string) $order->order_number, (int) ($inv['barcode_height'] ?? 32), (float) ($inv['barcode_width'] ?? 1.35), false) !!}
                        <div style="font-family: monospace; font-size: 10px; font-weight: bold; letter-spacing: 1px; margin-top: 2px;">{{ $order->order_number }}</div>
                    </div>
                @else
                    <div style="font-family: monospace; font-size: 13px; font-weight: bold; color: {{ $accent }};">{{ $order->order_number }}</div>
                @endif
            </div>
        </div>

        <div class="info-grid">
            <div>
                <strong style="text-transform: uppercase; font-size: 11px; color: #888;">CUSTOMER / SHIP TO:</strong>
                <p style="margin: 5px 0 0; font-weight: bold; font-size: {{ (int) ($inv['body_size'] ?? 13) + 1 }}px;">{{ $order->customer_name }}</p>
                <p style="margin: 2px 0;">{{ $order->delivery_address }}</p>
                <p style="margin: 2px 0;">Zone: {{ $order->city_zone === 'inside_dhaka' ? 'Inside Dhaka' : 'Outside Dhaka' }}</p>
                <p style="margin: 2px 0;">Phone: <strong>{{ $order->customer_phone }}</strong></p>
                @if(! empty($inv['show_notes']) && $order->notes)
                    <p style="margin: 4px 0 0; color: #92400e; font-size: 11px;"><strong>Note:</strong> {{ $order->notes }}</p>
                @endif
            </div>
            <div style="text-align: right;">
                @if(! empty($inv['show_store_info']))
                    <strong style="text-transform: uppercase; font-size: 11px; color: #888;">STORE INFORMATION:</strong>
                    <p style="margin: 5px 0 0; font-weight: bold;">{{ $inv['store_name'] ?? 'Moutoshi Handbag BD' }}</p>
                    <p style="margin: 2px 0;">{{ \App\Models\Setting::get('address', 'Dhaka, Bangladesh') }}</p>
                    <p style="margin: 2px 0;">Hotline: {{ \App\Models\Setting::get('phone', '+880 1721-551970') }}</p>
                @endif
                @if(! empty($inv['show_payment']))
                    <p style="margin: 2px 0;">Payment: <strong>{{ strtoupper(str_replace('_', ' ', $order->payment_method)) }}</strong></p>
                @endif
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Item Description</th>
                    <th>Color / Variant</th>
                    <th style="text-align: center;">Qty</th>
                    <th style="text-align: right;">Unit Price</th>
                    <th style="text-align: right;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td><strong>{{ $item->product_name }}</strong></td>
                        <td>{{ $item->variant_name ?? 'Default' }}</td>
                        <td style="text-align: center;">{{ $item->quantity }}</td>
                        <td style="text-align: right;">৳ {{ number_format($item->price, 0) }}</td>
                        <td style="text-align: right;">৳ {{ number_format($item->total, 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="total-box">
            <p>Subtotal: ৳ {{ number_format($order->subtotal, 0) }}</p>
            <p>Delivery Charge: ৳ {{ number_format($order->delivery_charge, 0) }}</p>
            @if((float) $order->discount > 0)
                <p style="color: #b91c1c;">Discount: -৳ {{ number_format($order->discount, 0) }}</p>
            @endif
            <p class="grand-total">Total Amount: ৳ {{ number_format($order->total, 0) }}</p>
        </div>

        @if(! empty($inv['show_footer']) && ! empty($inv['footer_note']))
            <div style="margin-top: 36px; border-top: 1px dashed #ccc; padding-top: 15px; font-size: 11px; color: #777; text-align: center;">
                {{ $inv['footer_note'] }} Inquiries: {{ \App\Models\Setting::get('email', 'support@moutoshihandbag.shop') }}.
            </div>
        @endif
    </div>

</body>
</html>
