@php
    $lbl = $labelDesign ?? \App\Services\PrintDesignService::getLabelDesign();
    $fontStack = \App\Services\BarcodeService::fontStack((string) ($lbl['font_family'] ?? 'sans'));
    $accent = $lbl['accent_color'] ?? '#111111';
    $codBg = $lbl['cod_bg_color'] ?? '#111111';
    $codText = $lbl['cod_text_color'] ?? '#ffffff';
    $borderCss = match ($lbl['border_style'] ?? 'solid') {
        'none' => 'none',
        'dashed' => '1.5px dashed '.$accent,
        'double' => '3px double '.$accent,
        default => '1.5px solid '.$accent,
    };
    $widthIn = (float) ($lbl['width_in'] ?? 4.0);
    $padPx = (int) ($lbl['padding_px'] ?? 10);
    $gapPx = (int) ($lbl['gap_px'] ?? 7);
    $bodySize = (int) ($lbl['body_size'] ?? 11);
    $headerSize = (int) ($lbl['header_size'] ?? 14);
    $customerSize = (float) ($lbl['customer_size'] ?? 13.5);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Bulk Packing Labels ({{ $orders->count() }}) - Moutoshi Handbag</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Jost:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            font-family: {!! $fontStack !!};
            background: #e5e7eb;
            color: #111;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #1c1c1c;
            color: #fff;
            padding: 12px 20px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 2px solid #c9a66b;
            font-family: 'Inter', Arial, sans-serif;
        }
        .toolbar-title {
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .toolbar-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            border: 1px solid #444;
            border-radius: 3px;
            background: #2b2b2b;
            color: #fff;
            text-decoration: none;
            cursor: pointer;
        }
        .btn.active {
            background: #c9a66b;
            color: #111;
            border-color: #c9a66b;
        }
        .btn.print-primary {
            background: #059669;
            border-color: #059669;
            color: #fff;
        }
        .sheet-wrap {
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 18px;
        }

        /* Thermal Sticker Layout driven by Admin Settings Courier Label Studio */
        body.layout-thermal .label-card {
            width: {{ $widthIn }}in;
            height: auto;
            background: #fff;
            border: {{ $borderCss }};
            padding: {{ $padPx }}px {{ $padPx + 2 }}px;
            display: flex;
            flex-direction: column;
            gap: {{ $gapPx }}px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
        }

        /* A4 4-up Grid Layout (2x2 per sheet) */
        body.layout-a4 .a4-page {
            width: 210mm;
            min-height: auto;
            background: #fff;
            padding: 7mm;
            display: grid;
            grid-template-columns: 1fr 1fr;
            grid-auto-rows: max-content;
            gap: 6mm;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.14);
        }
        body.layout-a4 .label-card {
            border: {{ $borderCss }};
            padding: {{ $padPx }}px {{ $padPx + 1 }}px;
            display: flex;
            flex-direction: column;
            gap: {{ max(4, $gapPx - 1) }}px;
            background: #fff;
        }

        .lbl-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1.5px solid {{ $accent }};
            padding-bottom: 6px;
            margin-bottom: 2px;
        }
        .lbl-barcode-strip {
            border: 1px dashed #999;
            background: #fff;
            padding: 5px 8px 4px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .lbl-barcode-head {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 8.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #444;
            margin-bottom: 2px;
        }
        .lbl-barcode-code {
            font-family: monospace;
            font-size: 11px;
            font-weight: 900;
            letter-spacing: 0.14em;
            color: #111;
            margin-top: 2px;
        }
        .lbl-logo img {
            height: 28px;
            width: auto;
            object-fit: contain;
        }
        .lbl-meta {
            text-align: right;
            font-size: {{ max(9, $bodySize - 1) }}px;
            line-height: 1.35;
        }
        .lbl-order-no {
            font-size: {{ $headerSize }}px;
            font-weight: 900;
            font-family: monospace;
            letter-spacing: 0.04em;
            color: {{ $accent }};
        }
        .zone-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 6px;
            font-size: 10px;
        }
        .zone-pill {
            background: {{ $accent }};
            color: #fff;
            padding: 3px 8px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            font-size: 10px;
        }
        .consignment-pill {
            border: 1px solid {{ $accent }};
            padding: 2px 7px;
            font-family: monospace;
            font-weight: 800;
            font-size: 10px;
            color: {{ $accent }};
        }
        .ship-box {
            border: 1.5px solid {{ $accent }};
            padding: 7px 9px;
        }
        .ship-label {
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #555;
            margin-bottom: 2px;
        }
        .ship-name {
            font-size: {{ $customerSize }}px;
            font-weight: 900;
            margin-bottom: 1px;
        }
        .ship-phone {
            font-size: {{ $customerSize }}px;
            font-weight: 900;
            font-family: monospace;
            margin-bottom: 3px;
        }
        .ship-address {
            font-size: {{ $bodySize }}px;
            line-height: 1.35;
            color: #111;
        }
        .items-box { margin: 0; }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: {{ $bodySize }}px;
        }
        .items-table th {
            text-align: left;
            font-size: 9px;
            text-transform: uppercase;
            border-bottom: 1px solid {{ $accent }};
            padding: 3px 2px;
        }
        .items-table td {
            padding: 4px 2px;
            border-bottom: 1px dashed #ccc;
            vertical-align: top;
        }
        .cod-box {
            background: {{ $codBg }};
            color: {{ $codText }};
            padding: 8px 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2px;
        }
        .cod-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }
        .cod-amount {
            font-size: {{ max(14, $headerSize + 3) }}px;
            font-weight: 900;
            font-family: monospace;
        }
        .lbl-footer {
            border-top: 1px dashed #999;
            padding-top: 5px;
            font-size: 9px;
            color: #444;
            display: flex;
            justify-content: space-between;
            gap: 8px;
        }

        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .sheet-wrap { padding: 0; gap: 0; display: block; }
            body.layout-thermal { margin: 0; }
            body.layout-thermal .label-card {
                width: {{ $widthIn }}in;
                height: auto;
                border: {{ $lbl['border_style'] === 'none' ? 'none' : $borderCss }};
                box-shadow: none;
                page-break-after: always;
                break-after: page;
            }
            body.layout-thermal .label-card:last-child {
                page-break-after: auto;
                break-after: auto;
            }
            body.layout-a4 .a4-page {
                width: 100%;
                min-height: auto;
                height: auto;
                padding: 0;
                box-shadow: none;
                page-break-after: always;
                break-after: page;
            }
            body.layout-a4 .a4-page:last-child {
                page-break-after: auto;
                break-after: auto;
            }
        }
        @if($layout === 'thermal')
            @page { size: {{ $widthIn }}in 6in; margin: 0.05in; }
        @else
            @page { size: A4 portrait; margin: 7mm; }
        @endif
    </style>
</head>
<body class="layout-{{ $layout }}">

    @php $idsQuery = $orders->pluck('id')->implode(','); @endphp
    <div class="toolbar">
        <div class="toolbar-title">
            🖨️ Moutoshi Bulk Packing Labels — {{ $orders->count() }} Parcel(s)
        </div>
        <div class="toolbar-actions">
            <a href="{{ route('admin.settings.index') }}#print-design-section" class="btn">
                🎨 Edit Label Design
            </a>
            <a href="{{ route('admin.orders.bulk-labels', ['ids' => $idsQuery, 'layout' => 'thermal']) }}"
               class="btn {{ $layout === 'thermal' ? 'active' : '' }}">
                {{ $widthIn }}×6 Thermal Sticker
            </a>
            <a href="{{ route('admin.orders.bulk-labels', ['ids' => $idsQuery, 'layout' => 'a4']) }}"
               class="btn {{ $layout === 'a4' ? 'active' : '' }}">
                A4 Sheet (4 per page)
            </a>
            <button type="button" onclick="window.print()" class="btn print-primary">
                🖨️ Print All ({{ $orders->count() }})
            </button>
            <a href="{{ route('admin.orders.index') }}" class="btn">← Back</a>
        </div>
    </div>

    <div class="sheet-wrap">
        @if($layout === 'a4')
            @foreach($orders->chunk(4) as $chunk)
                <div class="a4-page">
                    @foreach($chunk as $order)
                        @include('admin.orders.partials.packing-label-card', ['order' => $order, 'storePhone' => $storePhone, 'storeAddress' => $storeAddress, 'labelDesign' => $lbl])
                    @endforeach
                </div>
            @endforeach
        @else
            @foreach($orders as $order)
                @include('admin.orders.partials.packing-label-card', ['order' => $order, 'storePhone' => $storePhone, 'storeAddress' => $storeAddress, 'labelDesign' => $lbl])
            @endforeach
        @endif
    </div>

</body>
</html>
