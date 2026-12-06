<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Bulk Packing Labels ({{ $orders->count() }}) - Moutoshi Handbag</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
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

        /* 4x6 Thermal Sticker Layout */
        body.layout-thermal .label-card {
            width: 4in;
            min-height: 5.85in;
            background: #fff;
            border: 1.5px solid #111;
            padding: 12px 14px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
        }

        /* A4 4-up Grid Layout (2x2 per sheet) */
        body.layout-a4 .a4-page {
            width: 210mm;
            min-height: 290mm;
            background: #fff;
            padding: 8mm;
            display: grid;
            grid-template-columns: 1fr 1fr;
            grid-template-rows: 1fr 1fr;
            gap: 6mm;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.14);
        }
        body.layout-a4 .label-card {
            border: 1.5px solid #111;
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: #fff;
        }

        .lbl-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #111;
            padding-bottom: 8px;
            margin-bottom: 8px;
        }
        .lbl-logo img {
            height: 28px;
            width: auto;
            object-fit: contain;
        }
        .lbl-meta {
            text-align: right;
            font-size: 10px;
            line-height: 1.35;
        }
        .lbl-order-no {
            font-size: 14px;
            font-weight: 900;
            font-family: monospace;
            letter-spacing: 0.04em;
        }
        .zone-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 6px;
            margin-bottom: 8px;
            font-size: 10px;
        }
        .zone-pill {
            background: #111;
            color: #fff;
            padding: 3px 8px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            font-size: 10px;
        }
        .consignment-pill {
            border: 1px solid #111;
            padding: 2px 7px;
            font-family: monospace;
            font-weight: 800;
            font-size: 10px;
        }
        .ship-box {
            border: 1.5px solid #222;
            padding: 8px 10px;
            margin-bottom: 8px;
        }
        .ship-label {
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #555;
            margin-bottom: 3px;
        }
        .ship-name {
            font-size: 14px;
            font-weight: 900;
            margin-bottom: 2px;
        }
        .ship-phone {
            font-size: 14px;
            font-weight: 900;
            font-family: monospace;
            margin-bottom: 4px;
        }
        .ship-address {
            font-size: 11px;
            line-height: 1.4;
            color: #111;
        }
        .items-box {
            margin-bottom: 8px;
            flex: 1;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
        }
        .items-table th {
            text-align: left;
            font-size: 9px;
            text-transform: uppercase;
            border-bottom: 1px solid #111;
            padding: 3px 2px;
        }
        .items-table td {
            padding: 4px 2px;
            border-bottom: 1px dashed #ccc;
            vertical-align: top;
        }
        .cod-box {
            background: #111;
            color: #fff;
            padding: 8px 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
        }
        .cod-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }
        .cod-amount {
            font-size: 17px;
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
            body.layout-thermal {
                margin: 0;
            }
            body.layout-thermal .label-card {
                width: 4in;
                height: 5.9in;
                border: 1px solid #000;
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
                height: 280mm;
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
            @page { size: 4in 6in; margin: 0.05in; }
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
            <a href="{{ route('admin.orders.bulk-labels', ['ids' => $idsQuery, 'layout' => 'thermal']) }}"
               class="btn {{ $layout === 'thermal' ? 'active' : '' }}">
                4×6 Thermal Sticker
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
                        @include('admin.orders.partials.packing-label-card', ['order' => $order, 'storePhone' => $storePhone, 'storeAddress' => $storeAddress])
                    @endforeach
                </div>
            @endforeach
        @else
            @foreach($orders as $order)
                @include('admin.orders.partials.packing-label-card', ['order' => $order, 'storePhone' => $storePhone, 'storeAddress' => $storeAddress])
            @endforeach
        @endif
    </div>

</body>
</html>
