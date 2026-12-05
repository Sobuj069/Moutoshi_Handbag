<?php

namespace App\Support;

class ImageOptimizer
{
    /**
     * Resolve a local image URL to its optimized WebP counterpart (or small thumbnail) when present in public/.
     */
    public static function webpUrl(?string $url, bool $small = false): string
    {
        if (! $url) {
            return asset('assets/images/logo.webp');
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return asset('assets/images/logo.webp');
        }

        $path = parse_url($trimmed, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return $trimmed;
        }

        // Only optimize same-origin local paths
        $host = parse_url($trimmed, PHP_URL_HOST);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        if ($host && $appHost && strcasecmp($host, $appHost) !== 0 && ! in_array(strtolower($host), ['localhost', '127.0.0.1'], true)) {
            return $trimmed;
        }

        $relativePath = ltrim($path, '/');
        if (! preg_match('/\.(jpe?g|png)$/i', $relativePath)) {
            return $trimmed;
        }

        $baseNoExt = preg_replace('/\.(jpe?g|png)$/i', '', $relativePath);
        if (! is_string($baseNoExt)) {
            return $trimmed;
        }

        if ($small) {
            $smallCandidate = $baseNoExt.'-sm.webp';
            if (is_file(public_path($smallCandidate))) {
                return asset($smallCandidate);
            }
        }

        $webpCandidate = $baseNoExt.'.webp';
        if (is_file(public_path($webpCandidate))) {
            return asset($webpCandidate);
        }

        return $trimmed;
    }
}
