@php
    $idsQuery = $products->pluck('id')->implode(',');
    $barcodeService = app(\App\Services\BarcodeService::class);
    $d = $design ?? \App\Services\BarcodeService::getDesignConfig();
    $fontStack = \App\Services\BarcodeService::fontStack((string) ($d['font_family'] ?? 'mono'));
    $borderCss = match ($d['border_style'] ?? 'solid') {
        'none' => 'none',
        'dashed' => '1px dashed #6b7280',
        default => '1px solid #111111',
    };
    $stickers = [];
    $activeBrandLabel = (string) ($d['brand_text'] ?? $brandLabel ?? 'MOUTOSHI HANDBAG');
    $hasCustomSingleOverride = $products->count() === 1 && ! empty($customCode);

    foreach ($products as $prod) {
        $code = $hasCustomSingleOverride ? $customCode : $prod->resolved_barcode;
        $titleText = ($products->count() === 1 && ! empty($customTitle)) ? $customTitle : $prod->title;
        $svg = $barcodeService->renderSvg($code, (int) ($d['bar_height'] ?? 32), (float) ($d['bar_width'] ?? 1.35), false);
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
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Print Product Barcodes ({{ count($stickers) }}) - Moutoshi Handbag</title>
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
            background: #18181b;
            color: #fff;
            padding: 12px 20px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            border-bottom: 2px solid #c9a66b;
            font-family: 'Inter', Arial, sans-serif;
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
            padding: 7px 12px;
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
        .designer-bar {
            background: #f8fafc;
            border-bottom: 1px solid #d1d5db;
            padding: 12px 20px;
            font-family: 'Inter', Arial, sans-serif;
            font-size: 11.5px;
        }
        .designer-grid {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 10px;
        }
        .d-field {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }
        .d-field label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            color: #52525b;
        }
        .d-field input,
        .d-field select {
            padding: 5px 8px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 12px;
            background: #fff;
            color: #111;
        }
        .d-num { width: 64px; text-align: center; }
        .d-txt { width: 135px; }

        .sheet-wrap {
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
        }

        /* Thermal Sticker Layout using Custom mm Size */
        body.layout-thermal .sticker-card {
            width: {{ (int) $d['width_mm'] }}mm;
            min-height: {{ (int) $d['height_mm'] }}mm;
            background: #fff;
            border: {{ $borderCss }};
            padding: {{ (int) $d['padding_mm'] }}mm;
            font-family: {!! $fontStack !!};
            text-align: {{ $d['text_align'] ?? 'center' }};
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 2px;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
        }

        /* A4 Multi-Sticker Sheet */
        body.layout-a4 .a4-sheet {
            width: 210mm;
            background: #fff;
            padding: 8mm;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax({{ (int) $d['width_mm'] }}mm, 1fr));
            gap: 4mm;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.14);
        }
        body.layout-a4 .sticker-card {
            border: {{ $borderCss === 'none' ? '1px dashed #cbd5e1' : $borderCss }};
            padding: {{ (int) $d['padding_mm'] }}mm;
            font-family: {!! $fontStack !!};
            text-align: {{ $d['text_align'] ?? 'center' }};
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 2px;
            background: #fff;
            min-height: {{ (int) $d['height_mm'] }}mm;
        }

        .stk-brand {
            font-size: {{ (int) $d['brand_size'] }}px;
            font-weight: 800;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #444;
        }
        .stk-title {
            font-size: {{ (int) $d['title_size'] }}px;
            font-weight: 800;
            line-height: 1.2;
            color: #111;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .stk-svg {
            width: 100%;
            display: flex;
            justify-content: {{ ($d['text_align'] ?? 'center') === 'left' ? 'flex-start' : (($d['text_align'] ?? 'center') === 'right' ? 'flex-end' : 'center') }};
            margin: 1px 0;
        }
        .stk-code {
            font-size: {{ (int) $d['code_size'] }}px;
            font-weight: 800;
            letter-spacing: {{ (float) $d['code_spacing'] }}px;
            color: #111;
        }
        .stk-meta {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: {{ max(7, (int) $d['brand_size']) }}px;
            font-weight: 700;
            color: #111;
            margin-top: 1px;
        }

        @media print {
            body { background: #fff; }
            .toolbar, .designer-bar { display: none !important; }
            .sheet-wrap { padding: 0; gap: 0; display: block; }
            body.layout-thermal .sticker-card {
                width: {{ (int) $d['width_mm'] }}mm;
                min-height: {{ (int) $d['height_mm'] }}mm;
                border: {{ $d['border_style'] === 'none' ? 'none' : $borderCss }};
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
            @page { size: {{ (int) $d['width_mm'] }}mm {{ (int) $d['height_mm'] }}mm; margin: 1mm; }
        @else
            @page { size: A4 portrait; margin: 6mm; }
        @endif
    </style>
</head>
<body class="layout-{{ $layout }}">

    @php
        $queryBase = [
            'ids' => $idsQuery ?: null,
            'copies' => $copies,
            'brand' => $activeBrandLabel,
            'custom_code' => $customCode ?: null,
            'custom_title' => $customTitle ?: null,
            'width_mm' => $d['width_mm'],
            'height_mm' => $d['height_mm'],
            'bar_height' => $d['bar_height'],
            'bar_width' => $d['bar_width'],
            'padding_mm' => $d['padding_mm'],
            'font_family' => $d['font_family'],
            'brand_size' => $d['brand_size'],
            'title_size' => $d['title_size'],
            'code_size' => $d['code_size'],
            'code_spacing' => $d['code_spacing'],
            'border_style' => $d['border_style'],
            'text_align' => $d['text_align'],
            'show_brand' => $d['show_brand'] ? '1' : '0',
            'show_title' => $d['show_title'] ? '1' : '0',
            'show_code' => $d['show_code'] ? '1' : '0',
            'show_sku' => $d['show_sku'] ? '1' : '0',
            'price' => $d['show_price'] ? '1' : '0',
        ];
    @endphp

    <div class="toolbar">
        <div class="toolbar-title">
            <svg width="16" height="14" viewBox="0 0 24 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M3 4v12M7 4v12M10 4v12M14 4v12M17 4v12M21 4v12"/>
            </svg>
            Barcode Stickers — {{ count($stickers) }} Label(s) ({{ $d['width_mm'] }}×{{ $d['height_mm'] }}mm)
        </div>

        <div class="toolbar-controls">
            <a href="{{ route('admin.products.barcodes', array_filter(array_merge($queryBase, ['layout' => 'thermal']))) }}"
               class="btn {{ $layout === 'thermal' ? 'active' : '' }}">
                Thermal ({{ $d['width_mm'] }}×{{ $d['height_mm'] }}mm)
            </a>
            <a href="{{ route('admin.products.barcodes', array_filter(array_merge($queryBase, ['layout' => 'a4']))) }}"
               class="btn {{ $layout === 'a4' ? 'active' : '' }}">
                A4 Sheet
            </a>
            <button type="button" onclick="window.print()" class="btn print-primary">
                🖨️ Print ({{ count($stickers) }})
            </button>
            <a href="{{ route('admin.products.index') }}" class="btn">← Back</a>
        </div>
    </div>

    <!-- A-to-Z On-Page Barcode Size, Structure, Font & Text Designer -->
    <div class="designer-bar">
        <form method="GET" action="{{ route('admin.products.barcodes') }}" class="designer-grid">
            @if($idsQuery !== '')
                <input type="hidden" name="ids" value="{{ $idsQuery }}">
            @endif
            <input type="hidden" name="layout" value="{{ $layout }}">

            <div class="d-field">
                <label>Brand Text</label>
                <input type="text" name="brand" value="{{ $activeBrandLabel }}" class="d-txt">
            </div>

            @if($products->count() === 1)
                <div class="d-field">
                    <label>Code</label>
                    <input type="text" name="custom_code" value="{{ $hasCustomSingleOverride ? $customCode : $products->first()->resolved_barcode }}" class="d-txt" style="font-family:monospace;">
                </div>
                <div class="d-field">
                    <label>Title</label>
                    <input type="text" name="custom_title" value="{{ !empty($customTitle) ? $customTitle : $products->first()->title }}" class="d-txt">
                </div>
            @endif

            <div class="d-field">
                <label>W (mm)</label>
                <input type="number" name="width_mm" min="25" max="110" value="{{ $d['width_mm'] }}" class="d-num">
            </div>
            <div class="d-field">
                <label>H (mm)</label>
                <input type="number" name="height_mm" min="15" max="160" value="{{ $d['height_mm'] }}" class="d-num">
            </div>
            <div class="d-field">
                <label>Bar H (px)</label>
                <input type="number" name="bar_height" min="16" max="90" value="{{ $d['bar_height'] }}" class="d-num">
            </div>
            <div class="d-field">
                <label>Bar W</label>
                <input type="number" name="bar_width" min="0.8" max="3.0" step="0.05" value="{{ $d['bar_width'] }}" class="d-num">
            </div>

            <div class="d-field">
                <label>Font Select</label>
                <select name="font_family">
                    <option value="mono" {{ ($d['font_family'] ?? 'mono') === 'mono' ? 'selected' : '' }}>Monospace</option>
                    <option value="sans" {{ ($d['font_family'] ?? '') === 'sans' ? 'selected' : '' }}>Clean Sans</option>
                    <option value="serif" {{ ($d['font_family'] ?? '') === 'serif' ? 'selected' : '' }}>Luxury Serif</option>
                    <option value="modern" {{ ($d['font_family'] ?? '') === 'modern' ? 'selected' : '' }}>Jost Modern</option>
                    <option value="condensed" {{ ($d['font_family'] ?? '') === 'condensed' ? 'selected' : '' }}>Bold Condensed</option>
                </select>
            </div>

            <div class="d-field">
                <label>Brand px</label>
                <input type="number" name="brand_size" min="6" max="18" value="{{ $d['brand_size'] }}" class="d-num">
            </div>
            <div class="d-field">
                <label>Title px</label>
                <input type="number" name="title_size" min="7" max="20" value="{{ $d['title_size'] }}" class="d-num">
            </div>
            <div class="d-field">
                <label>Code px</label>
                <input type="number" name="code_size" min="7" max="22" value="{{ $d['code_size'] }}" class="d-num">
            </div>
            <div class="d-field">
                <label>Spacing</label>
                <input type="number" name="code_spacing" min="0" max="6" step="0.5" value="{{ $d['code_spacing'] }}" class="d-num">
            </div>

            <div class="d-field">
                <label>Border</label>
                <select name="border_style">
                    <option value="solid" {{ ($d['border_style'] ?? 'solid') === 'solid' ? 'selected' : '' }}>Solid</option>
                    <option value="dashed" {{ ($d['border_style'] ?? '') === 'dashed' ? 'selected' : '' }}>Dashed</option>
                    <option value="none" {{ ($d['border_style'] ?? '') === 'none' ? 'selected' : '' }}>None</option>
                </select>
            </div>

            <div class="d-field">
                <label>Align</label>
                <select name="text_align">
                    <option value="center" {{ ($d['text_align'] ?? 'center') === 'center' ? 'selected' : '' }}>Center</option>
                    <option value="left" {{ ($d['text_align'] ?? '') === 'left' ? 'selected' : '' }}>Left</option>
                    <option value="right" {{ ($d['text_align'] ?? '') === 'right' ? 'selected' : '' }}>Right</option>
                </select>
            </div>

            <div class="d-field">
                <label>Copies</label>
                <input type="number" name="copies" min="1" max="50" value="{{ $copies }}" class="d-num">
            </div>

            <div class="d-field" style="flex-direction:row;align-items:center;gap:10px;padding-bottom:6px;">
                <input type="hidden" name="show_brand" value="0">
                <label style="display:inline-flex;align-items:center;gap:3px;cursor:pointer;font-size:11px;text-transform:none;">
                    <input type="checkbox" name="show_brand" value="1" {{ $d['show_brand'] ? 'checked' : '' }}> Brand
                </label>
                <input type="hidden" name="show_title" value="0">
                <label style="display:inline-flex;align-items:center;gap:3px;cursor:pointer;font-size:11px;text-transform:none;">
                    <input type="checkbox" name="show_title" value="1" {{ $d['show_title'] ? 'checked' : '' }}> Title
                </label>
                <input type="hidden" name="show_code" value="0">
                <label style="display:inline-flex;align-items:center;gap:3px;cursor:pointer;font-size:11px;text-transform:none;">
                    <input type="checkbox" name="show_code" value="1" {{ $d['show_code'] ? 'checked' : '' }}> Code
                </label>
                <input type="hidden" name="show_sku" value="0">
                <label style="display:inline-flex;align-items:center;gap:3px;cursor:pointer;font-size:11px;text-transform:none;">
                    <input type="checkbox" name="show_sku" value="1" {{ $d['show_sku'] ? 'checked' : '' }}> SKU
                </label>
                <input type="hidden" name="price" value="0">
                <label style="display:inline-flex;align-items:center;gap:3px;cursor:pointer;font-size:11px;text-transform:none;">
                    <input type="checkbox" name="price" value="1" {{ $d['show_price'] ? 'checked' : '' }}> Price
                </label>
            </div>

            <button type="submit" class="btn" style="background:#111;border-color:#111;">Apply Style</button>
        </form>
    </div>

    <div class="sheet-wrap">
        @if($layout === 'a4')
            @foreach(array_chunk($stickers, 24) as $page)
                <div class="a4-sheet">
                    @foreach($page as $stk)
                        <div class="sticker-card">
                            @if($d['show_brand'])
                                <div class="stk-brand">{{ $activeBrandLabel }}</div>
                            @endif
                            @if($d['show_title'])
                                <div class="stk-title">{{ $stk['title'] }}</div>
                            @endif
                            <div class="stk-svg">{!! $stk['svg'] !!}</div>
                            @if($d['show_code'])
                                <div class="stk-code">{{ $stk['code'] }}</div>
                            @endif
                            @if($d['show_price'] || ($d['show_sku'] && $stk['sku'] !== ''))
                                <div class="stk-meta">
                                    <span>{{ $d['show_sku'] ? $stk['sku'] : '' }}</span>
                                    @if($d['show_price'])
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
                    @if($d['show_brand'])
                        <div class="stk-brand">{{ $activeBrandLabel }}</div>
                    @endif
                    @if($d['show_title'])
                        <div class="stk-title">{{ $stk['title'] }}</div>
                    @endif
                    <div class="stk-svg">{!! $stk['svg'] !!}</div>
                    @if($d['show_code'])
                        <div class="stk-code">{{ $stk['code'] }}</div>
                    @endif
                    @if($d['show_price'] || ($d['show_sku'] && $stk['sku'] !== ''))
                        <div class="stk-meta">
                            <span>{{ $d['show_sku'] ? $stk['sku'] : '' }}</span>
                            @if($d['show_price'])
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
