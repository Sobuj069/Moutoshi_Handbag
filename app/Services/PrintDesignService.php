<?php

namespace App\Services;

use App\Models\Setting;

class PrintDesignService
{
    /**
     * Default Invoice Design configuration (applies to Print Invoice & PNG Invoice).
     *
     * @return array<string, mixed>
     */
    public static function defaultInvoiceDesign(): array
    {
        return [
            'theme' => 'classic',
            'accent_color' => '#1c1c1c',
            'surface_bg' => '#ffffff',
            'text_color' => '#222222',
            'font_family' => 'sans',
            'title_text' => 'INVOICE',
            'tagline' => 'BANGLADESH • MOUTOSHI HANDBAG • HANDBAG HAVEN',
            'store_name' => 'Moutoshi Handbag BD',
            'footer_note' => 'Thank you for shopping with Moutoshi Handbag (Handbag Haven)! Please inspect parcel upon delivery.',
            'logo_height' => 48,
            'title_size' => 18,
            'body_size' => 13,
            'padding_px' => 30,
            'barcode_height' => 32,
            'barcode_width' => 1.35,
            'border_style' => 'solid',
            'show_logo' => true,
            'show_tagline' => true,
            'show_barcode' => true,
            'show_store_info' => true,
            'show_payment' => true,
            'show_notes' => true,
            'show_footer' => true,
        ];
    }

    /**
     * Default Courier Packing Label configuration (applies to 4x6 Thermal & A4 4-up labels).
     *
     * @return array<string, mixed>
     */
    public static function defaultLabelDesign(): array
    {
        return [
            'theme' => 'classic',
            'width_in' => 4.0,
            'padding_px' => 10,
            'gap_px' => 7,
            'font_family' => 'sans',
            'accent_color' => '#111111',
            'cod_bg_color' => '#111111',
            'cod_text_color' => '#ffffff',
            'border_style' => 'solid',
            'header_size' => 14,
            'customer_size' => 13.5,
            'body_size' => 11,
            'barcode_height' => 34,
            'barcode_width' => 1.5,
            'hotline_prefix' => 'HOTLINE:',
            'ship_to_label' => 'SHIP TO (CUSTOMER)',
            'cod_label' => 'COD COLLECT AMOUNT',
            'footer_note' => 'Inspect parcel on delivery',
            'show_logo' => true,
            'show_zone_pill' => true,
            'show_consignment' => true,
            'show_items' => true,
            'show_cod_box' => true,
            'show_barcode' => true,
            'show_notes' => true,
            'show_footer' => true,
        ];
    }

    /**
     * Retrieve merged Invoice Design configuration.
     *
     * @return array<string, mixed>
     */
    public static function getInvoiceDesign(): array
    {
        $defaults = self::defaultInvoiceDesign();

        try {
            $raw = (string) Setting::get('invoice_design_json', '');
            if ($raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    return array_merge($defaults, $decoded);
                }
            }
        } catch (\Throwable) {
        }

        return $defaults;
    }

    /**
     * Retrieve merged Courier Packing Label Design configuration.
     *
     * @return array<string, mixed>
     */
    public static function getLabelDesign(): array
    {
        $defaults = self::defaultLabelDesign();

        try {
            $raw = (string) Setting::get('courier_label_design_json', '');
            if ($raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    return array_merge($defaults, $decoded);
                }
            }
        } catch (\Throwable) {
        }

        return $defaults;
    }

    /**
     * Sanitize & save Invoice Design theme JSON.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function saveInvoiceDesign(array $input): array
    {
        $current = self::getInvoiceDesign();
        $allowedFonts = ['sans', 'serif', 'modern', 'mono', 'condensed'];
        $allowedBorders = ['solid', 'dashed', 'none'];

        $sanitized = [
            'theme' => preg_replace('/[^a-z0-9_\-]/i', '', (string) ($input['theme'] ?? $current['theme'])) ?: 'custom',
            'accent_color' => self::sanitizeHexColor((string) ($input['accent_color'] ?? $current['accent_color']), '#1c1c1c'),
            'surface_bg' => self::sanitizeHexColor((string) ($input['surface_bg'] ?? $current['surface_bg']), '#ffffff'),
            'text_color' => self::sanitizeHexColor((string) ($input['text_color'] ?? $current['text_color']), '#222222'),
            'font_family' => in_array($input['font_family'] ?? $current['font_family'], $allowedFonts, true)
                ? (string) ($input['font_family'] ?? $current['font_family'])
                : 'sans',
            'title_text' => mb_substr(trim((string) ($input['title_text'] ?? $current['title_text'])), 0, 40) ?: 'INVOICE',
            'tagline' => mb_substr(trim((string) ($input['tagline'] ?? $current['tagline'])), 0, 120),
            'store_name' => mb_substr(trim((string) ($input['store_name'] ?? $current['store_name'])), 0, 80) ?: 'Moutoshi Handbag BD',
            'footer_note' => mb_substr(trim((string) ($input['footer_note'] ?? $current['footer_note'])), 0, 260),
            'logo_height' => max(24, min(80, (int) ($input['logo_height'] ?? $current['logo_height']))),
            'title_size' => max(12, min(32, (int) ($input['title_size'] ?? $current['title_size']))),
            'body_size' => max(10, min(18, (int) ($input['body_size'] ?? $current['body_size']))),
            'padding_px' => max(12, min(52, (int) ($input['padding_px'] ?? $current['padding_px']))),
            'barcode_height' => max(20, min(64, (int) ($input['barcode_height'] ?? $current['barcode_height']))),
            'barcode_width' => round(max(0.9, min(2.4, (float) ($input['barcode_width'] ?? $current['barcode_width']))), 2),
            'border_style' => in_array($input['border_style'] ?? $current['border_style'], $allowedBorders, true)
                ? (string) ($input['border_style'] ?? $current['border_style'])
                : 'solid',
            'show_logo' => filter_var($input['show_logo'] ?? $current['show_logo'], FILTER_VALIDATE_BOOLEAN),
            'show_tagline' => filter_var($input['show_tagline'] ?? $current['show_tagline'], FILTER_VALIDATE_BOOLEAN),
            'show_barcode' => filter_var($input['show_barcode'] ?? $current['show_barcode'], FILTER_VALIDATE_BOOLEAN),
            'show_store_info' => filter_var($input['show_store_info'] ?? $current['show_store_info'], FILTER_VALIDATE_BOOLEAN),
            'show_payment' => filter_var($input['show_payment'] ?? $current['show_payment'], FILTER_VALIDATE_BOOLEAN),
            'show_notes' => filter_var($input['show_notes'] ?? $current['show_notes'], FILTER_VALIDATE_BOOLEAN),
            'show_footer' => filter_var($input['show_footer'] ?? $current['show_footer'], FILTER_VALIDATE_BOOLEAN),
        ];

        Setting::set('invoice_design_json', (string) json_encode($sanitized));

        return $sanitized;
    }

    /**
     * Sanitize & save Courier Print Label Design theme JSON.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function saveLabelDesign(array $input): array
    {
        $current = self::getLabelDesign();
        $allowedFonts = ['sans', 'mono', 'modern', 'serif', 'condensed'];
        $allowedBorders = ['solid', 'dashed', 'double', 'none'];

        $sanitized = [
            'theme' => preg_replace('/[^a-z0-9_\-]/i', '', (string) ($input['theme'] ?? $current['theme'])) ?: 'custom',
            'width_in' => round(max(2.5, min(5.5, (float) ($input['width_in'] ?? $current['width_in']))), 2),
            'padding_px' => max(4, min(22, (int) ($input['padding_px'] ?? $current['padding_px']))),
            'gap_px' => max(3, min(16, (int) ($input['gap_px'] ?? $current['gap_px']))),
            'font_family' => in_array($input['font_family'] ?? $current['font_family'], $allowedFonts, true)
                ? (string) ($input['font_family'] ?? $current['font_family'])
                : 'sans',
            'accent_color' => self::sanitizeHexColor((string) ($input['accent_color'] ?? $current['accent_color']), '#111111'),
            'cod_bg_color' => self::sanitizeHexColor((string) ($input['cod_bg_color'] ?? $current['cod_bg_color']), '#111111'),
            'cod_text_color' => self::sanitizeHexColor((string) ($input['cod_text_color'] ?? $current['cod_text_color']), '#ffffff'),
            'border_style' => in_array($input['border_style'] ?? $current['border_style'], $allowedBorders, true)
                ? (string) ($input['border_style'] ?? $current['border_style'])
                : 'solid',
            'header_size' => max(10, min(20, (int) ($input['header_size'] ?? $current['header_size']))),
            'customer_size' => round(max(10, min(20, (float) ($input['customer_size'] ?? $current['customer_size']))), 1),
            'body_size' => max(8, min(15, (int) ($input['body_size'] ?? $current['body_size']))),
            'barcode_height' => max(20, min(60, (int) ($input['barcode_height'] ?? $current['barcode_height']))),
            'barcode_width' => round(max(0.9, min(2.4, (float) ($input['barcode_width'] ?? $current['barcode_width']))), 2),
            'hotline_prefix' => mb_substr(trim((string) ($input['hotline_prefix'] ?? $current['hotline_prefix'])), 0, 30),
            'ship_to_label' => mb_substr(trim((string) ($input['ship_to_label'] ?? $current['ship_to_label'])), 0, 40) ?: 'SHIP TO (CUSTOMER)',
            'cod_label' => mb_substr(trim((string) ($input['cod_label'] ?? $current['cod_label'])), 0, 40) ?: 'COD COLLECT AMOUNT',
            'footer_note' => mb_substr(trim((string) ($input['footer_note'] ?? $current['footer_note'])), 0, 80),
            'show_logo' => filter_var($input['show_logo'] ?? $current['show_logo'], FILTER_VALIDATE_BOOLEAN),
            'show_zone_pill' => filter_var($input['show_zone_pill'] ?? $current['show_zone_pill'], FILTER_VALIDATE_BOOLEAN),
            'show_consignment' => filter_var($input['show_consignment'] ?? $current['show_consignment'], FILTER_VALIDATE_BOOLEAN),
            'show_items' => filter_var($input['show_items'] ?? $current['show_items'], FILTER_VALIDATE_BOOLEAN),
            'show_cod_box' => filter_var($input['show_cod_box'] ?? $current['show_cod_box'], FILTER_VALIDATE_BOOLEAN),
            'show_barcode' => filter_var($input['show_barcode'] ?? $current['show_barcode'], FILTER_VALIDATE_BOOLEAN),
            'show_notes' => filter_var($input['show_notes'] ?? $current['show_notes'], FILTER_VALIDATE_BOOLEAN),
            'show_footer' => filter_var($input['show_footer'] ?? $current['show_footer'], FILTER_VALIDATE_BOOLEAN),
        ];

        Setting::set('courier_label_design_json', (string) json_encode($sanitized));

        return $sanitized;
    }

    /**
     * Validate and normalize a #RRGGBB hex color.
     */
    public static function sanitizeHexColor(string $hex, string $fallback = '#111111'): string
    {
        $clean = trim($hex);
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $clean)) {
            return strtolower($clean);
        }

        return $fallback;
    }

    /**
     * Convert a #RRGGBB hex color into [r, g, b] integers for GD imagecolorallocate.
     *
     * @return array{0: int, 1: int, 2: int}
     */
    public static function hexToRgb(string $hex): array
    {
        $clean = ltrim(self::sanitizeHexColor($hex, '#1c1c1c'), '#');

        return [
            hexdec(substr($clean, 0, 2)),
            hexdec(substr($clean, 2, 2)),
            hexdec(substr($clean, 4, 2)),
        ];
    }
}
