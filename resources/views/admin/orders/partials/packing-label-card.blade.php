@php
    $lbl = $labelDesign ?? \App\Services\PrintDesignService::getLabelDesign();
    $barcodeSvg = ! empty($lbl['show_barcode'])
        ? app(\App\Services\BarcodeService::class)->renderSvg((string) $order->order_number, (int) ($lbl['barcode_height'] ?? 34), (float) ($lbl['barcode_width'] ?? 1.5), false)
        : '';
@endphp
<div class="label-card">
    <div class="lbl-header">
        <div class="lbl-logo">
            @if(! empty($lbl['show_logo']))
                <img src="{{ asset('assets/images/logo.png') }}" alt="Moutoshi Handbag">
            @else
                <div style="font-size: 13px; font-weight: 900; letter-spacing: 0.05em;">MOUTOSHI HANDBAG</div>
            @endif
            <div style="font-size: 8.5px; font-weight: 700; letter-spacing: 0.08em; margin-top: 2px;">
                {{ $lbl['hotline_prefix'] ?? 'HOTLINE:' }} {{ $storePhone }}
            </div>
        </div>
        <div class="lbl-meta">
            <div class="lbl-order-no">#{{ $order->order_number }}</div>
            <div>{{ $order->created_at?->format('d M Y, h:i A') }}</div>
        </div>
    </div>

    @if(! empty($lbl['show_zone_pill']) || ! empty($lbl['show_consignment']))
        <div class="zone-row">
            @if(! empty($lbl['show_zone_pill']))
                <span class="zone-pill">{{ $order->city_zone === 'inside_dhaka' ? 'INSIDE DHAKA' : 'OUTSIDE DHAKA' }}</span>
            @else
                <span></span>
            @endif
            @if(! empty($lbl['show_consignment']))
                @if($order->consignment_id)
                    <span class="consignment-pill">PATHAO: {{ $order->consignment_id }}</span>
                @else
                    <span style="font-weight: 700; text-transform: uppercase;">{{ strtoupper(str_replace('_', ' ', (string) $order->payment_method)) }}</span>
                @endif
            @endif
        </div>
    @endif

    <div class="ship-box">
        <div class="ship-label">{{ $lbl['ship_to_label'] ?? 'SHIP TO (CUSTOMER)' }}</div>
        <div class="ship-name">{{ $order->customer_name }}</div>
        <div class="ship-phone">📞 {{ $order->customer_phone }}</div>
        <div class="ship-address">{{ $order->delivery_address }}</div>
        @if(! empty($lbl['show_notes']) && $order->notes)
            <div style="margin-top: 3px; font-size: 9.5px; font-weight: 700; border-top: 1px dotted #999; padding-top: 2px;">
                Note: {{ $order->notes }}
            </div>
        @endif
    </div>

    @if(! empty($lbl['show_items']))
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
    @endif

    @if(! empty($lbl['show_cod_box']))
        <div class="cod-box">
            <div>
                <div class="cod-label">{{ $order->payment_status === 'paid' ? 'PREPAID / PAID' : ($lbl['cod_label'] ?? 'COD COLLECT AMOUNT') }}</div>
                <div style="font-size: 9px; opacity: 0.85;">
                    Sub: ৳{{ number_format((float) $order->subtotal, 0) }} + Del: ৳{{ number_format((float) $order->delivery_charge, 0) }}@if((float) $order->discount > 0) - Disc: ৳{{ number_format((float) $order->discount, 0) }}@endif
                </div>
            </div>
            <div class="cod-amount">
                {{ $order->payment_status === 'paid' ? '৳ 0 (PAID)' : '৳ ' . number_format((float) $order->total, 0) }}
            </div>
        </div>
    @endif

    @if(! empty($lbl['show_barcode']))
        <div class="lbl-barcode-strip">
            <div class="lbl-barcode-head">
                <span style="display:inline-flex;align-items:center;gap:4px;">
                    <svg width="13" height="11" viewBox="0 0 24 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M3 4v12M7 4v12M10 4v12M14 4v12M17 4v12M21 4v12"/>
                    </svg>
                    INVOICE BARCODE
                </span>
                <span>SCAN FOR ID ONLY</span>
            </div>
            {!! $barcodeSvg !!}
            <div class="lbl-barcode-code">{{ $order->order_number }}</div>
        </div>
    @endif

    @if(! empty($lbl['show_footer']))
        <div class="lbl-footer">
            <span>From: Moutoshi Handbag ({{ $storeAddress }})</span>
            <span>{{ $lbl['footer_note'] ?? 'Inspect parcel on delivery' }}</span>
        </div>
    @endif
</div>
