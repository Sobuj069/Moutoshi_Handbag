<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Print Product Barcodes ({{ $products->count() }}) - Moutoshi Handbag</title>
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
            background: #18181b;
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
            letter-spacing: 0.06em;
            text-transform: uppercase;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .toolbar-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 13px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border: 1px solid #444;
            border-radius: 4px;
            background: #27272a;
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
        .copies-form {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            background: #27272a;
            border: 1px solid #444;
            border-radius: 4px;
            padding: 4px 10px;
        }
        .copies-form input[type="number"],
        .copies-form input[type="text"] {
            padding: 3px 6px;
            font-size: 11.5px;
            font-weight: 700;
            border: 1px solid #555;
            border-radius: 3px;
            background: #18181b;
            color: #fff;
        }
        .copies-form input[type="number"] {
            width: 50px;
            text-align: center;
        }
        .copies-form input[type="text"] {
            width: 120px;
        }

        .sheet-wrap {
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 16px;
        }

        /* Thermal Sticker Layout (50mm x 30mm / ~2x1.2in) */
        body.layout-thermal .sticker-card {
            width: 54mm;
            min-height: 30mm;
            background: #fff;
            border: 1px solid #111;
            padding: 4px 7px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 2px;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
        }

        /* A4 Multi-Sticker Sheet (3 columns x 8 rows = 24 per sheet) */
        body.layout-a4 .a4-sheet {
            width: 210mm;
            background: #fff;
            padding: 8mm;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 4mm;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.14);
        }
        body.layout-a4 .sticker-card {
            border: 1px dashed #9ca3af;
            padding: 6px 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 2px;
            background: #fff;
            min-height: 31mm;
        }

        .stk-brand {
            font-size: 7.5px;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #444;
        }
        .stk-title {
            font-size: 9.5px;
            font-weight: 800;
            line-height: 1.15;
            color: #111;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .stk-svg {
            width: 100%;
            display: flex;
            justify-content: center;
            margin: 1px 0;
        }
        .stk-code {
            font-family: monospace;
            font-size: 9.5px;
            font-weight: 800;
            letter-spacing: 0.1em;
            color: #111;
        }
        .stk-meta {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 8.5px;
            font-weight: 700;
            color: #111;
            padding: 0 2px;
        }

        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .sheet-wrap { padding: 0; gap: 0; display: block; }
            body.layout-thermal .sticker-card {
                width: 50mm;
                min-height: 30mm;
                border: none;
                box-shadow: none;
                page-break-after: always;
                break-after: page;
            }
            body.layout-thermal .sticker-card:last-child {
                page-break-after: auto;
                break-after: auto;
            }
            body.layout-a4 .a4-sheet {
                width: 100%;
                padding: 0;
                box-shadow: none;
                page-break-after: always;
                break-after: page;
            }
            body.layout-a4 .a4-sheet:last-child {
                page-break-after: auto;
                break-after: auto;
            }
        }
        @if($layout === 'thermal')
            @page { size: 50mm 30mm; margin: 1mm; }
        @else
            @page { size: A4 portrait; margin: 6mm; }
        @endif
    </style>
</head>
<body class="layout-{{ $layout }}">

    @php
        $idsQuery = $products->pluck('id')->implode(',');
        $barcodeService = app(\App\Services\BarcodeService::class);
        $stickers = [];
        $activeBrandLabel = $brandLabel ?? 'MOUTOSHI HANDBAG';
        $hasCustomSingleOverride = $products->count() === 1 && ! empty($customCode);
        foreach ($products as $prod) {
            $code = $hasCustomSingleOverride ? $customCode : $prod->resolved_barcode;
            $titleText = ($products->count() === 1 && ! empty($customTitle)) ? $customTitle : $prod->title;
            $svg = $barcodeService->renderSvg($code, 30, 1.25, false);
            for ($c = 0; $c < $copies; $c++) {
                $stickers[] = [
                    'title' => $titleText,
                    'sku' => $prod->sku ?: '',
                    'code' => $code,
                    'price' => '৳' . number_format((float) $prod->price, 0),
                    'svg' => $svg,
                ];
            }
        }
    @endphp

    <div class="toolbar">
        <div class="toolbar-title">
            <svg width="16" height="14" viewBox="0 0 24 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M3 4v12M7 4v12M10 4v12M14 4v12M17 4v12M21 4v12"/>
            </svg>
            Product Barcode Stickers — {{ count($stickers) }} Label(s)
        </div>

        <div class="toolbar-controls">
            <form method="GET" action="{{ route('admin.products.barcodes') }}" class="copies-form" style="flex-wrap:wrap;">
                @if($idsQuery !== '')
                    <input type="hidden" name="ids" value="{{ $idsQuery }}">
                @endif
                <input type="hidden" name="layout" value="{{ $layout }}">
                <label for="brandInput">Brand:</label>
                <input id="brandInput" type="text" name="brand" value="{{ $activeBrandLabel }}" placeholder="Brand label">
                @if($products->count() === 1)
                    <label for="customCodeInput">Code:</label>
                    <input id="customCodeInput" type="text" name="custom_code" value="{{ $hasCustomSingleOverride ? $customCode : $products->first()->resolved_barcode }}" placeholder="Custom barcode" style="font-family:monospace;">
                    <label for="customTitleInput">Title:</label>
                    <input id="customTitleInput" type="text" name="custom_title" value="{{ !empty($customTitle) ? $customTitle : $products->first()->title }}" placeholder="Custom title">
                @endif
                <label for="copiesInput">Copies:</label>
                <input id="copiesInput" type="number" name="copies" min="1" max="50" value="{{ $copies }}">
                <label style="display:inline-flex;align-items:center;gap:4px;cursor:pointer;">
                    <input type="checkbox" name="price" value="1" {{ $showPrice ? 'checked' : '' }}> Price
                </label>
                <button type="submit" class="btn" style="padding:4px 10px;">Apply</button>
            </form>

            <a href="{{ route('admin.products.barcodes', array_filter(['ids' => $idsQuery ?: null, 'layout' => 'thermal', 'copies' => $copies, 'price' => $showPrice ? '1' : '0', 'brand' => $activeBrandLabel, 'custom_code' => $customCode ?: null, 'custom_title' => $customTitle ?: null])) }}"
               class="btn {{ $layout === 'thermal' ? 'active' : '' }}">
                Thermal Sticker (50×30mm)
            </a>
            <a href="{{ route('admin.products.barcodes', array_filter(['ids' => $idsQuery ?: null, 'layout' => 'a4', 'copies' => $copies, 'price' => $showPrice ? '1' : '0', 'brand' => $activeBrandLabel, 'custom_code' => $customCode ?: null, 'custom_title' => $customTitle ?: null])) }}"
               class="btn {{ $layout === 'a4' ? 'active' : '' }}">
                A4 Sheet (24/page)
            </a>
            <button type="button" onclick="window.print()" class="btn print-primary">
                🖨️ Print Barcodes ({{ count($stickers) }})
            </button>
            <a href="{{ route('admin.products.index') }}" class="btn">← Back</a>
        </div>
    </div>

    <div class="sheet-wrap">
        @if($layout === 'a4')
            @foreach(array_chunk($stickers, 24) as $page)
                <div class="a4-sheet">
                    @foreach($page as $stk)
                        <div class="sticker-card">
                            <div class="stk-brand">{{ $activeBrandLabel }}</div>
                            <div class="stk-title">{{ $stk['title'] }}</div>
                            <div class="stk-svg">{!! $stk['svg'] !!}</div>
                            <div class="stk-code">{{ $stk['code'] }}</div>
                            @if($showPrice || $stk['sku'] !== '')
                                <div class="stk-meta">
                                    <span>{{ $stk['sku'] }}</span>
                                    @if($showPrice)
                                        <span>{{ $stk['price'] }}</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        @else
            @foreach($stickers as $stk)
                <div class="sticker-card">
                    <div class="stk-brand">{{ $activeBrandLabel }}</div>
                    <div class="stk-title">{{ $stk['title'] }}</div>
                    <div class="stk-svg">{!! $stk['svg'] !!}</div>
                    <div class="stk-code">{{ $stk['code'] }}</div>
                    @if($showPrice || $stk['sku'] !== '')
                        <div class="stk-meta">
                            <span>{{ $stk['sku'] }}</span>
                            @if($showPrice)
                                <span>{{ $stk['price'] }}</span>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        @endif
    </div>

</body>
</html>
