<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use RuntimeException;

class InvoiceImageService
{
    /**
     * Generate a tamper-proof HMAC signature for an order's public invoice PNG URL.
     */
    public function signature(Order $order): string
    {
        $key = (string) config('app.key', 'moutoshi-invoice-key');

        return substr(hash_hmac('sha256', $order->id.'|'.$order->order_number, $key), 0, 24);
    }

    /**
     * Verify a signature against an order.
     */
    public function verifySignature(Order $order, string $signature): bool
    {
        return hash_equals($this->signature($order), $signature);
    }

    /**
     * Public signed PNG URL so WhatsApp Cloud API / UltraMsg / browsers can load the visual invoice directly.
     */
    public function publicImageUrl(Order $order): string
    {
        return route('invoice.image', [
            'orderNumber' => $order->order_number,
            'signature' => $this->signature($order),
        ]);
    }

    /**
     * Render the visual Moutoshi Handbag invoice as a crisp PNG binary string.
     */
    public function renderPng(Order $order): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('PHP GD extension is required to generate invoice images.');
        }

        $order->loadMissing('items');

        $regularFont = $this->resolveFont(false);
        $boldFont = $this->resolveFont(true);
        $currency = $this->resolveCurrencyPrefix($regularFont);
        $design = PrintDesignService::getInvoiceDesign();

        [$accR, $accG, $accB] = PrintDesignService::hexToRgb((string) ($design['accent_color'] ?? '#1c1c1c'));
        [$bgR, $bgG, $bgB] = PrintDesignService::hexToRgb((string) ($design['surface_bg'] ?? '#ffffff'));
        [$txtR, $txtG, $txtB] = PrintDesignService::hexToRgb((string) ($design['text_color'] ?? '#222222'));

        $width = 1200;
        $outerPad = 40;
        $innerPad = 48;
        $left = $outerPad + $innerPad;
        $right = $width - $outerPad - $innerPad;
        $contentWidth = $right - $left;

        // Pre-wrap text blocks so we compute exact dynamic canvas height
        $addressLines = $this->wrapText((string) $order->delivery_address, $regularFont, 14, 470);
        if ($addressLines === []) {
            $addressLines = ['-'];
        }

        $wrappedItems = [];
        foreach ($order->items as $item) {
            $nameLines = $this->wrapText((string) $item->product_name, $boldFont, 14, 450);
            $variantLines = $this->wrapText((string) ($item->variant_name ?: 'Default'), $regularFont, 14, 175);
            $maxLines = max(count($nameLines), count($variantLines), 1);
            $rowHeight = max(56, ($maxLines * 24) + 28);

            $wrappedItems[] = [
                'name_lines' => $nameLines,
                'variant_lines' => $variantLines,
                'quantity' => (int) $item->quantity,
                'price' => $currency.number_format((float) $item->price, 0),
                'total' => $currency.number_format((float) $item->total, 0),
                'height' => $rowHeight,
            ];
        }

        $storeEmail = trim((string) Setting::get('email', 'support@moutoshihandbag.shop')) ?: 'support@moutoshihandbag.shop';
        $storePhone = trim((string) Setting::get('phone', '01721551970')) ?: '01721551970';
        $customFooter = trim((string) ($design['footer_note'] ?? ''));
        $footerText = $customFooter !== ''
            ? "{$customFooter} Inquiries: {$storeEmail}"
            : "Thank you for shopping with Moutoshi Handbag (Handbag Haven)! Please inspect parcel upon delivery. For queries, contact us at {$storeEmail}.";
        $footerLines = $this->wrapText($footerText, $regularFont, 12, $contentWidth - 60);

        $infoHeight = max(145, 76 + (count($addressLines) * 24) + 64);
        $itemsHeight = array_sum(array_column($wrappedItems, 'height'));
        $hasDiscount = (float) $order->discount > 0;
        $totalsHeight = $hasDiscount ? 170 : 140;
        $footerHeight = 82 + (count($footerLines) * 22);

        // Header (~150) + Info + Table Header (48) + Items + Totals + Footer + Padding
        $height = max(720, ($outerPad * 2) + ($innerPad * 2) + 146 + $infoHeight + 48 + $itemsHeight + $totalsHeight + $footerHeight);

        $img = imagecreatetruecolor($width, $height);
        imagealphablending($img, true);
        imagesavealpha($img, true);

        // Palette driven by saved Invoice Design Theme
        $white = imagecolorallocate($img, $bgR, $bgG, $bgB);
        $bgOuter = imagecolorallocate($img, $bgR, $bgG, $bgB);
        $borderLight = imagecolorallocate($img, 232, 232, 232);
        $tableHeadBg = imagecolorallocate($img, 247, 247, 247);
        $tableBorder = imagecolorallocate($img, 221, 221, 221);
        $rowBorder = imagecolorallocate($img, 238, 238, 238);
        $dashColor = imagecolorallocate($img, 204, 204, 204);
        $darkLine = imagecolorallocate($img, $accR, $accG, $accB);
        $black = imagecolorallocate($img, 0, 0, 0);
        $textDark = imagecolorallocate($img, $txtR, $txtG, $txtB);
        $textMid = imagecolorallocate($img, 85, 85, 85);
        $textMuted = imagecolorallocate($img, 119, 119, 119);
        $textLabel = imagecolorallocate($img, 136, 136, 136);
        $discountRed = imagecolorallocate($img, 185, 28, 28);

        imagefilledrectangle($img, 0, 0, $width, $height, $bgOuter);
        imagefilledrectangle($img, $outerPad, $outerPad, $width - $outerPad, $height - $outerPad, $white);
        imagerectangle($img, $outerPad, $outerPad, $width - $outerPad, $height - $outerPad, $borderLight);

        $y = $outerPad + $innerPad;

        // 1. HEADER: Logo + Tagline (Left) | INVOICE + Order # + Date (Right)
        $logoDrawnHeight = 0;
        $logoPath = public_path('assets/images/logo.png');
        if (! empty($design['show_logo']) && is_file($logoPath)) {
            $logoSrc = @imagecreatefrompng($logoPath);
            if ($logoSrc !== false) {
                $srcW = imagesx($logoSrc);
                $srcH = imagesy($logoSrc);
                $targetH = 74;
                $targetW = (int) round(($srcW / max(1, $srcH)) * $targetH);
                imagecopyresampled($img, $logoSrc, $left, $y, 0, 0, $targetW, $targetH, $srcW, $srcH);
                imagedestroy($logoSrc);
                $logoDrawnHeight = $targetH;
            }
        }

        $brandStoreName = strtoupper((string) ($design['store_name'] ?? 'MOUTOSHI HANDBAG'));
        if ($logoDrawnHeight === 0) {
            $this->drawText($img, 22, $left, $y + 36, $darkLine, $boldFont, $brandStoreName);
            $logoDrawnHeight = 48;
        }

        if (! empty($design['show_tagline']) && trim((string) ($design['tagline'] ?? '')) !== '') {
            $this->drawSpacedText(
                $img,
                10.5,
                $left,
                $y + $logoDrawnHeight + 24,
                $textMuted,
                $regularFont,
                (string) $design['tagline'],
                1.1
            );
        }

        $orderDate = $order->created_at ? $order->created_at->format('d M, Y') : now()->format('d M, Y');
        $invoiceHeading = strtoupper((string) ($design['title_text'] ?? 'INVOICE'));
        $this->drawTextRight($img, 23, $right, $y + 28, $darkLine, $boldFont, $invoiceHeading);
        $this->drawTextRight($img, 14.5, $right, $y + 62, $textMid, $regularFont, 'Order #'.$order->order_number);
        $this->drawTextRight($img, 12.5, $right, $y + 88, $textMuted, $regularFont, 'Date: '.$orderDate);

        $y += max($logoDrawnHeight + 46, 118);

        // Header bottom solid divider (3px)
        imagefilledrectangle($img, $left, $y, $right, $y + 3, $darkLine);
        $y += 38;

        // 2. CUSTOMER / SHIP TO (Left) | STORE INFORMATION (Right)
        $infoStartY = $y;

        $this->drawText($img, 11.5, $left, $y, $textLabel, $boldFont, 'CUSTOMER / SHIP TO:');
        $y += 30;
        $this->drawText($img, 16, $left, $y, $black, $boldFont, (string) $order->customer_name);
        $y += 26;

        foreach ($addressLines as $line) {
            $this->drawText($img, 14, $left, $y, $textDark, $regularFont, $line);
            $y += 24;
        }

        $zoneLabel = $order->city_zone === 'inside_dhaka' ? 'Inside Dhaka' : 'Outside Dhaka';
        $this->drawText($img, 14, $left, $y, $textDark, $regularFont, 'Zone: '.$zoneLabel);
        $y += 25;

        $phonePrefix = 'Phone: ';
        $this->drawText($img, 14, $left, $y, $textDark, $regularFont, $phonePrefix);
        $prefixW = $this->measureTextWidth($regularFont, 14, $phonePrefix);
        $this->drawText($img, 14, $left + $prefixW + 2, $y, $black, $boldFont, (string) $order->customer_phone);

        // Right column: STORE INFORMATION
        $ry = $infoStartY;
        if (! empty($design['show_store_info'])) {
            $this->drawTextRight($img, 11.5, $right, $ry, $textLabel, $boldFont, 'STORE INFORMATION:');
            $ry += 30;
            $this->drawTextRight($img, 15, $right, $ry, $black, $boldFont, (string) ($design['store_name'] ?? 'Moutoshi Handbag BD'));
            $ry += 26;
            $this->drawTextRight($img, 14, $right, $ry, $textDark, $regularFont, 'Dhaka, Bangladesh');
            $ry += 25;
            $this->drawTextRight($img, 14, $right, $ry, $textDark, $regularFont, 'Hotline: '.$storePhone);
            $ry += 25;
        }

        if (! empty($design['show_payment'])) {
            $paymentValue = strtoupper(str_replace('_', ' ', (string) ($order->payment_method ?: 'CASH ON DELIVERY')));
            $paymentPrefix = 'Payment: ';
            $payValW = $this->measureTextWidth($boldFont, 14, $paymentValue);
            $this->drawTextRight($img, 14, $right, $ry, $black, $boldFont, $paymentValue);
            $this->drawTextRight($img, 14, $right - $payValW - 4, $ry, $textDark, $regularFont, $paymentPrefix);
        }

        $y = max($y, $ry) + 48;

        // 3. ITEMS TABLE
        $colItem = $left + 14;
        $colVariant = $left + 488;
        $colQtyCenter = $left + 710;
        $colUnitRight = $left + 860;
        $colTotalRight = $right - 14;

        $tableHeadH = 46;
        imagefilledrectangle($img, $left, $y, $right, $y + $tableHeadH, $tableHeadBg);
        imageline($img, $left, $y + $tableHeadH, $right, $y + $tableHeadH, $tableBorder);

        $headTextY = $y + 29;
        $this->drawText($img, 11.5, $colItem, $headTextY, $textDark, $boldFont, 'ITEM DESCRIPTION');
        $this->drawText($img, 11.5, $colVariant, $headTextY, $textDark, $boldFont, 'COLOR / VARIANT');
        $this->drawTextCenter($img, 11.5, $colQtyCenter, $headTextY, $textDark, $boldFont, 'QTY');
        $this->drawTextRight($img, 11.5, $colUnitRight, $headTextY, $textDark, $boldFont, 'UNIT PRICE');
        $this->drawTextRight($img, 11.5, $colTotalRight, $headTextY, $textDark, $boldFont, 'TOTAL');

        $y += $tableHeadH;

        foreach ($wrappedItems as $row) {
            $rowTop = $y;
            $rowBottom = $y + $row['height'];
            $textBaseY = $rowTop + 32;

            foreach ($row['name_lines'] as $idx => $line) {
                $this->drawText($img, 14, $colItem, $textBaseY + ($idx * 24), $black, $boldFont, $line);
            }
            foreach ($row['variant_lines'] as $idx => $line) {
                $this->drawText($img, 14, $colVariant, $textBaseY + ($idx * 24), $textDark, $regularFont, $line);
            }

            $this->drawTextCenter($img, 14, $colQtyCenter, $textBaseY, $textDark, $regularFont, (string) $row['quantity']);
            $this->drawTextRight($img, 14, $colUnitRight, $textBaseY, $textDark, $regularFont, $row['price']);
            $this->drawTextRight($img, 14, $colTotalRight, $textBaseY, $textDark, $regularFont, $row['total']);

            imageline($img, $left, $rowBottom, $right, $rowBottom, $rowBorder);
            $y = $rowBottom;
        }

        // 4. TOTALS SUMMARY
        $y += 42;
        $this->drawTextRight(
            $img,
            14.5,
            $right,
            $y,
            $textDark,
            $regularFont,
            'Subtotal: '.$currency.number_format((float) $order->subtotal, 0)
        );
        $y += 28;
        $this->drawTextRight(
            $img,
            14.5,
            $right,
            $y,
            $textDark,
            $regularFont,
            'Delivery Charge: '.$currency.number_format((float) $order->delivery_charge, 0)
        );

        if ($hasDiscount) {
            $y += 28;
            $this->drawTextRight(
                $img,
                14.5,
                $right,
                $y,
                $discountRed,
                $regularFont,
                'Discount: -'.$currency.number_format((float) $order->discount, 0)
            );
        }

        $y += 18;
        imagefilledrectangle($img, $left, $y, $right, $y + 3, $darkLine);
        $y += 34;

        $this->drawTextRight(
            $img,
            19,
            $right,
            $y,
            $black,
            $boldFont,
            'Total Amount: '.$currency.number_format((float) $order->total, 0)
        );

        // 5. FOOTER (Dashed line + Centered thank-you note)
        if (! empty($design['show_footer'])) {
            $y += 66;
            $this->drawDashedLine($img, $left, $y, $right, $y, $dashColor, 6, 4);
            $y += 30;

            $centerX = (int) round($width / 2);
            foreach ($footerLines as $line) {
                $this->drawTextCenter($img, 12, $centerX, $y, $textMuted, $regularFont, $line);
                $y += 22;
            }
        }

        ob_start();
        imagepng($img, null, 6);
        $binary = (string) ob_get_clean();
        imagedestroy($img);

        return $binary;
    }

    /**
     * Resolve regular or bold TTF font path (prefers bundled DejaVuSans).
     */
    protected function resolveFont(bool $bold): ?string
    {
        $candidates = $bold
            ? [
                resource_path('fonts/DejaVuSans-Bold.ttf'),
                '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
                'C:\\Windows\\Fonts\\arialbd.ttf',
            ]
            : [
                resource_path('fonts/DejaVuSans.ttf'),
                '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
                'C:\\Windows\\Fonts\\arial.ttf',
            ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Detect whether the selected font renders the Bengali Taka glyph (৳); otherwise use clean 'Tk '.
     */
    protected function resolveCurrencyPrefix(?string $fontPath): string
    {
        if (! $fontPath || ! function_exists('imagettfbbox')) {
            return 'Tk ';
        }

        // Render ৳ vs missing-glyph box to see if DejaVuSans / system font actually has U+09F3
        $taka = "\u{09F3}";
        $missing = "\u{09FF}";
        $imA = imagecreatetruecolor(40, 40);
        $imB = imagecreatetruecolor(40, 40);
        $wA = imagecolorallocate($imA, 255, 255, 255);
        $bA = imagecolorallocate($imA, 0, 0, 0);
        $wB = imagecolorallocate($imB, 255, 255, 255);
        $bB = imagecolorallocate($imB, 0, 0, 0);
        imagefill($imA, 0, 0, $wA);
        imagefill($imB, 0, 0, $wB);
        @imagettftext($imA, 18, 0, 6, 30, $bA, $fontPath, $taka);
        @imagettftext($imB, 18, 0, 6, 30, $bB, $fontPath, $missing);

        $diff = 0;
        for ($x = 0; $x < 40; $x++) {
            for ($y = 0; $y < 40; $y++) {
                if ((imagecolorat($imA, $x, $y) === $wA) !== (imagecolorat($imB, $x, $y) === $wB)) {
                    $diff++;
                }
            }
        }
        imagedestroy($imA);
        imagedestroy($imB);

        return $diff > 5 ? '৳ ' : 'Tk ';
    }

    /**
     * @return array<int, string>
     */
    protected function wrapText(string $text, ?string $fontPath, float $size, int $maxWidth): array
    {
        $clean = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        if ($clean === '') {
            return [];
        }

        $words = explode(' ', $clean);
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;
            if ($this->measureTextWidth($fontPath, $size, $candidate) <= $maxWidth) {
                $current = $candidate;
            } else {
                if ($current !== '') {
                    $lines[] = $current;
                }
                $current = $word;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }

    protected function measureTextWidth(?string $fontPath, float $size, string $text): int
    {
        if ($fontPath && function_exists('imagettfbbox')) {
            $box = @imagettfbbox($size, 0, $fontPath, $text);
            if (is_array($box)) {
                return (int) abs($box[2] - $box[0]);
            }
        }

        return strlen($text) * 9;
    }

    protected function drawText($img, float $size, int $x, int $y, int $color, ?string $fontPath, string $text): void
    {
        if ($fontPath && function_exists('imagettftext')) {
            imagettftext($img, $size, 0, $x, $y, $color, $fontPath, $text);

            return;
        }

        imagestring($img, 4, $x, max(0, $y - 14), $text, $color);
    }

    protected function drawTextRight($img, float $size, int $rightX, int $y, int $color, ?string $fontPath, string $text): void
    {
        $w = $this->measureTextWidth($fontPath, $size, $text);
        $this->drawText($img, $size, $rightX - $w, $y, $color, $fontPath, $text);
    }

    protected function drawTextCenter($img, float $size, int $centerX, int $y, int $color, ?string $fontPath, string $text): void
    {
        $w = $this->measureTextWidth($fontPath, $size, $text);
        $this->drawText($img, $size, (int) round($centerX - ($w / 2)), $y, $color, $fontPath, $text);
    }

    protected function drawSpacedText($img, float $size, int $x, int $y, int $color, ?string $fontPath, string $text, float $tracking): void
    {
        if (! $fontPath || ! function_exists('imagettftext')) {
            $this->drawText($img, $size, $x, $y, $color, null, $text);

            return;
        }

        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $cursorX = (float) $x;

        foreach ($chars as $ch) {
            imagettftext($img, $size, 0, (int) round($cursorX), $y, $color, $fontPath, $ch);
            $charW = $ch === ' ' ? ($size * 0.45) : max($this->measureTextWidth($fontPath, $size, $ch), (int) round($size * 0.35));
            $cursorX += $charW + $tracking;
        }
    }

    protected function drawDashedLine($img, int $x1, int $y1, int $x2, int $y2, int $color, int $dashLen, int $gapLen): void
    {
        $x = $x1;
        while ($x < $x2) {
            $end = min($x + $dashLen, $x2);
            imageline($img, $x, $y1, $end, $y2, $color);
            $x += $dashLen + $gapLen;
        }
    }
}
