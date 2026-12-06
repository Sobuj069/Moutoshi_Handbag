<div class="label-card">
    <div>
        <div class="lbl-header">
            <div class="lbl-logo">
                <img src="{{ asset('assets/images/logo.png') }}" alt="Moutoshi Handbag">
                <div style="font-size: 8.5px; font-weight: 700; letter-spacing: 0.08em; margin-top: 2px;">
                    HOTLINE: {{ $storePhone }}
                </div>
            </div>
            <div class="lbl-meta">
                <div class="lbl-order-no">#{{ $order->order_number }}</div>
                <div>{{ $order->created_at?->format('d M Y, h:i A') }}</div>
            </div>
        </div>

        <div class="zone-row">
            <span class="zone-pill">{{ $order->city_zone === 'inside_dhaka' ? 'INSIDE DHAKA' : 'OUTSIDE DHAKA' }}</span>
            @if($order->consignment_id)
                <span class="consignment-pill">PATHAO: {{ $order->consignment_id }}</span>
            @else
                <span style="font-weight: 700; text-transform: uppercase;">{{ strtoupper(str_replace('_', ' ', (string) $order->payment_method)) }}</span>
            @endif
        </div>

        <div class="ship-box">
            <div class="ship-label">SHIP TO (CUSTOMER)</div>
            <div class="ship-name">{{ $order->customer_name }}</div>
            <div class="ship-phone">📞 {{ $order->customer_phone }}</div>
            <div class="ship-address">{{ $order->delivery_address }}</div>
            @if($order->notes)
                <div style="margin-top: 4px; font-size: 10px; font-weight: 700; border-top: 1px dotted #999; padding-top: 3px;">
                    Note: {{ $order->notes }}
                </div>
            @endif
        </div>

        <div class="items-box">
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th style="text-align: center; width: 32px;">Qty</th>
                        <th style="text-align: right; width: 62px;">Price</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->product_name }}</strong>
                                @if($item->variant_name)
                                    <span style="color: #555;"> ({{ $item->variant_name }})</span>
                                @endif
                            </td>
                            <td style="text-align: center; font-weight: 800;">{{ $item->quantity }}</td>
                            <td style="text-align: right;">৳{{ number_format((float) $item->total, 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <div class="cod-box">
            <div>
                <div class="cod-label">{{ $order->payment_status === 'paid' ? 'PREPAID / PAID' : 'COD COLLECT AMOUNT' }}</div>
                <div style="font-size: 9px; opacity: 0.85;">
                    Sub: ৳{{ number_format((float) $order->subtotal, 0) }} + Del: ৳{{ number_format((float) $order->delivery_charge, 0) }}@if((float) $order->discount > 0) - Disc: ৳{{ number_format((float) $order->discount, 0) }}@endif
                </div>
            </div>
            <div class="cod-amount">
                {{ $order->payment_status === 'paid' ? '৳ 0 (PAID)' : '৳ ' . number_format((float) $order->total, 0) }}
            </div>
        </div>
        <div class="lbl-footer">
            <span>From: Moutoshi Handbag ({{ $storeAddress }})</span>
            <span>Inspect parcel on delivery</span>
        </div>
    </div>
</div>
