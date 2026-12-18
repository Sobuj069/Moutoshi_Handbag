<?php

namespace App\Support;

class CustomHoodieHelper
{
    /**
     * Build structured customization payload and human-readable variant summary string.
     *
     * @param  array<string, mixed>  $input
     * @return array{variant: string, custom_text: ?string, customization: ?array<string, string>}
     */
    public static function resolve(array $input, string $fallbackVariant = 'Default'): array
    {
        $customText = trim((string) ($input['custom_text'] ?? ''));
        $customText = mb_substr($customText, 0, 40);

        $customSize = trim((string) ($input['custom_size'] ?? ''));
        $customColor = trim((string) ($input['custom_color'] ?? ''));
        $customPlacement = trim((string) ($input['custom_placement'] ?? ''));
        $customFont = trim((string) ($input['custom_font'] ?? ''));
        $customTextColor = trim((string) ($input['custom_text_color'] ?? ''));

        $baseVariant = trim((string) ($input['variant'] ?? ''));
        if ($customColor !== '' && $baseVariant === '') {
            $baseVariant = $customColor;
        }
        if ($baseVariant === '') {
            $baseVariant = $fallbackVariant !== '' ? $fallbackVariant : 'Default';
        }

        $hasCustomization = $customText !== ''
            || $customSize !== ''
            || $customPlacement !== ''
            || $customFont !== ''
            || $customTextColor !== '';

        if (! $hasCustomization) {
            return [
                'variant' => $baseVariant,
                'custom_text' => null,
                'customization' => null,
            ];
        }

        $colorLabel = $customColor !== '' ? $customColor : $baseVariant;
        $parts = [];
        if ($colorLabel !== '' && $colorLabel !== 'Default') {
            $parts[] = $colorLabel;
        }
        if ($customSize !== '') {
            $parts[] = 'Size: '.$customSize;
        }

        if ($customText !== '') {
            $printDetails = array_values(array_filter([
                $customPlacement !== '' ? $customPlacement : null,
                $customTextColor !== '' ? $customTextColor : null,
                $customFont !== '' ? $customFont : null,
            ]));
            $detailSuffix = ! empty($printDetails) ? ' ('.implode(', ', $printDetails).')' : '';
            $parts[] = 'Custom: "'.$customText.'"'.$detailSuffix;
        }

        $formattedVariant = ! empty($parts) ? implode(' • ', $parts) : $baseVariant;
        $formattedVariant = mb_substr($formattedVariant, 0, 245);

        $customization = array_filter([
            'text' => $customText !== '' ? $customText : null,
            'size' => $customSize !== '' ? $customSize : null,
            'hoodie_color' => $colorLabel !== '' ? $colorLabel : null,
            'placement' => $customPlacement !== '' ? $customPlacement : null,
            'font' => $customFont !== '' ? $customFont : null,
            'text_color' => $customTextColor !== '' ? $customTextColor : null,
        ], fn ($v) => $v !== null);

        return [
            'variant' => $formattedVariant,
            'custom_text' => $customText !== '' ? $customText : null,
            'customization' => ! empty($customization) ? $customization : null,
        ];
    }

    /**
     * Standard hoodie studio options shared across Homepage, Studio Page, and Product Page.
     *
     * @return array<string, mixed>
     */
    public static function studioConfig(): array
    {
        return [
            'colors' => [
                ['name' => 'Jet Black', 'hex' => '#18181b', 'shade' => '#0c0c0f', 'highlight' => '#2b2b31', 'defaultText' => '#FFFFFF'],
                ['name' => 'Warm Cream', 'hex' => '#e8dfd1', 'shade' => '#cfc3b0', 'highlight' => '#f5efe6', 'defaultText' => '#18181B'],
                ['name' => 'Charcoal Grey', 'hex' => '#4b5057', 'shade' => '#363a40', 'highlight' => '#636972', 'defaultText' => '#FFFFFF'],
                ['name' => 'Midnight Navy', 'hex' => '#1e2b45', 'shade' => '#131d30', 'highlight' => '#2d3f63', 'defaultText' => '#E5C78E'],
                ['name' => 'Forest Olive', 'hex' => '#3f4d3b', 'shade' => '#2d382a', 'highlight' => '#53654e', 'defaultText' => '#F5EFE6'],
                ['name' => 'Deep Maroon', 'hex' => '#5e1e28', 'shade' => '#43131b', 'highlight' => '#7a2936', 'defaultText' => '#E5C78E'],
            ],
            'sizes' => [
                ['code' => 'S', 'chest' => '38"', 'length' => '26"'],
                ['code' => 'M', 'chest' => '40"', 'length' => '27"'],
                ['code' => 'L', 'chest' => '42"', 'length' => '28"'],
                ['code' => 'XL', 'chest' => '44"', 'length' => '29"'],
                ['code' => 'XXL', 'chest' => '46"', 'length' => '30"'],
            ],
            'placements' => [
                ['id' => 'Front Chest', 'label' => 'Front Chest', 'side' => 'front'],
                ['id' => 'Left Pocket', 'label' => 'Left Chest', 'side' => 'front'],
                ['id' => 'Back Large', 'label' => 'Back Large', 'side' => 'back'],
            ],
            'fonts' => [
                ['id' => 'Bold Block', 'label' => 'Bold Block', 'css' => "'Jost', 'Arial Black', sans-serif", 'weight' => '800', 'style' => 'normal', 'tracking' => '0.14em', 'transform' => 'uppercase'],
                ['id' => 'Luxury Serif', 'label' => 'Luxury Serif', 'css' => "Georgia, 'Times New Roman', serif", 'weight' => '700', 'style' => 'normal', 'tracking' => '0.1em', 'transform' => 'none'],
                ['id' => 'Street Script', 'label' => 'Script / Cursive', 'css' => "'Brush Script MT', 'Segoe Script', cursive", 'weight' => '600', 'style' => 'italic', 'tracking' => '0.02em', 'transform' => 'none'],
                ['id' => 'Minimal Mono', 'label' => 'Minimal Mono', 'css' => "'Courier New', monospace", 'weight' => '700', 'style' => 'normal', 'tracking' => '0.18em', 'transform' => 'uppercase'],
            ],
            'textColors' => [
                ['name' => 'Pure White', 'hex' => '#FFFFFF'],
                ['name' => 'Champagne Gold', 'hex' => '#E5C78E'],
                ['name' => 'Jet Black', 'hex' => '#18181B'],
                ['name' => 'Crimson Red', 'hex' => '#DC2626'],
                ['name' => 'Blush Pink', 'hex' => '#F472B6'],
                ['name' => 'Sky Blue', 'hex' => '#38BDF8'],
            ],
            'presets' => ['MOUTOSHI', 'QUEEN', 'KING', 'DHAKA 99', 'SOULMATE', 'ভালোবাসা'],
        ];
    }
}
