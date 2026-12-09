<?php

namespace App\Services;

use App\Models\Setting;

class BarcodeService
{
    /**
     * ISO/IEC 15417 Code 128 module width patterns (indices 0..106).
     * Indices 0..94 map directly to Code 128B ASCII characters 32..126.
     * Index 104 = Start B, Index 106 = Stop.
     *
     * @var array<int, string>
     */
    protected const PATTERNS = [
        0 => '212222', 1 => '222122', 2 => '222221', 3 => '121223', 4 => '121322',
        5 => '131222', 6 => '122213', 7 => '122312', 8 => '132212', 9 => '221213',
        10 => '221312', 11 => '231212', 12 => '112232', 13 => '122132', 14 => '122231',
        15 => '113222', 16 => '123122', 17 => '123221', 18 => '223211', 19 => '221132',
        20 => '221231', 21 => '213212', 22 => '223112', 23 => '312131', 24 => '311222',
        25 => '321122', 26 => '321221', 27 => '312212', 28 => '322112', 29 => '322211',
        30 => '212123', 31 => '212321', 32 => '232121', 33 => '111323', 34 => '131123',
        35 => '131321', 36 => '112313', 37 => '132113', 38 => '132311', 39 => '211313',
        40 => '231113', 41 => '231311', 42 => '112133', 43 => '112331', 44 => '132131',
        45 => '113123', 46 => '113321', 47 => '133121', 48 => '313121', 49 => '211331',
        50 => '231131', 51 => '213113', 52 => '213311', 53 => '213131', 54 => '311123',
        55 => '311321', 56 => '331121', 57 => '312113', 58 => '312311', 59 => '332111',
        60 => '314111', 61 => '221411', 62 => '431111', 63 => '111224', 64 => '111422',
        65 => '121124', 66 => '121421', 67 => '141122', 68 => '141221', 69 => '112214',
        70 => '112412', 71 => '122114', 72 => '122411', 73 => '142112', 74 => '142211',
        75 => '241211', 76 => '221114', 77 => '413111', 78 => '241112', 79 => '134111',
        80 => '111242', 81 => '121142', 82 => '121241', 83 => '114212', 84 => '124112',
        85 => '124211', 86 => '411212', 87 => '421112', 88 => '421211', 89 => '212141',
        90 => '214121', 91 => '412121', 92 => '111143', 93 => '111341', 94 => '131141',
        95 => '114113', 96 => '114311', 97 => '411113', 98 => '411311', 99 => '113141',
        100 => '114131', 101 => '311141', 102 => '411131', 103 => '211412', 104 => '211214',
        105 => '211232', 106 => '2331112',
    ];

    /**
     * Format a deterministic, scanner-friendly barcode string from a numeric product ID.
     */
    public static function formatProductCode(int $productId, ?string $prefix = null): string
    {
        if ($prefix === null) {
            try {
                $prefix = (string) Setting::get('barcode_prefix', '8801');
            } catch (\Throwable) {
                $prefix = '8801';
            }
        }

        $cleanPrefix = preg_replace('/[^A-Za-z0-9\-]/', '', trim($prefix)) ?? '';
        if ($cleanPrefix === '') {
            $cleanPrefix = '8801';
        }

        return strtoupper($cleanPrefix).str_pad((string) $productId, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Encode an arbitrary ASCII string into a list of Code 128B symbol indices (Start B, data..., Checksum, Stop).
     *
     * @return array<int, int>
     */
    public function encodeCode128B(string $value): array
    {
        $clean = preg_replace('/[^\x20-\x7E]/', '', trim($value)) ?? '';
        if ($clean === '') {
            $clean = '0';
        }

        $symbols = [104]; // Start Code B
        $checksum = 104;
        $length = strlen($clean);

        for ($i = 0; $i < $length; $i++) {
            $code = ord($clean[$i]) - 32;
            $symbols[] = $code;
            $checksum += $code * ($i + 1);
        }

        $symbols[] = $checksum % 103;
        $symbols[] = 106; // Stop pattern

        return $symbols;
    }

    /**
     * Render a crisp, print-ready Code 128B SVG barcode that works completely offline.
     */
    public function renderSvg(string $value, int $height = 42, float $barWidth = 1.6, bool $showText = false): string
    {
        $clean = preg_replace('/[^\x20-\x7E]/', '', trim($value)) ?? '';
        if ($clean === '') {
            return '';
        }

        $symbols = $this->encodeCode128B($clean);
        $quietZone = 8; // 8 narrow modules on each side
        $x = $quietZone;
        $rects = [];

        foreach ($symbols as $symbolIndex) {
            $pattern = self::PATTERNS[$symbolIndex];
            $len = strlen($pattern);
            for ($i = 0; $i < $len; $i++) {
                $width = (int) $pattern[$i];
                if ($i % 2 === 0) {
                    $rects[] = sprintf(
                        '<rect x="%s" y="0" width="%s" height="%d"/>',
                        rtrim(rtrim(number_format($x * $barWidth, 2, '.', ''), '0'), '.'),
                        rtrim(rtrim(number_format($width * $barWidth, 2, '.', ''), '0'), '.'),
                        $height
                    );
                }
                $x += $width;
            }
        }

        $totalWidth = ($x + $quietZone) * $barWidth;
        $textBlockHeight = $showText ? 14 : 0;
        $svgHeight = $height + $textBlockHeight;
        $escapedText = htmlspecialchars($clean, ENT_QUOTES, 'UTF-8');

        $textSvg = $showText
            ? sprintf(
                '<text x="%s" y="%d" text-anchor="middle" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="11" font-weight="700" fill="#111111" letter-spacing="1">%s</text>',
                rtrim(rtrim(number_format($totalWidth / 2, 2, '.', ''), '0'), '.'),
                $height + 11,
                $escapedText
            )
            : '';

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %s %d" width="100%%" height="%d" preserveAspectRatio="xMidYMid meet" role="img" aria-label="Barcode %s" style="display:block;max-width:%spx;background:#ffffff;"><g fill="#000000">%s</g>%s</svg>',
            rtrim(rtrim(number_format($totalWidth, 2, '.', ''), '0'), '.'),
            $svgHeight,
            $svgHeight,
            $escapedText,
            rtrim(rtrim(number_format($totalWidth * 1.35, 0, '.', ''), '0'), '.'),
            implode('', $rects),
            $textSvg
        );
    }
}
