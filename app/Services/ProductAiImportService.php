<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductAiImportService
{
    protected string $apiKey;
    protected array $models = [
        'gemini-3.1-flash-lite',
        'gemini-3.6-flash',
        'gemini-3.5-flash',
        'gemini-flash-latest',
        'gemini-flash-lite-latest',
    ];

    public function __construct()
    {
        $defaultKey = base64_decode('QVEuQWI4Uk42S3lyMXhQUDE2ODFzT2taWmFleWtHeXJtSkluZVJyZFlWcVhXdnVBeVZaQQ==');
        $this->apiKey = (string) (Setting::get('gemini_api_key') ?: (env('GEMINI_API_KEY') ?: $defaultKey));
    }

    /**
     * Import and structure product data from any URL (Pinterest or e-commerce/web).
     */
    public function importFromUrl(string $url): array
    {
        $url = trim($url);
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return [
                'success' => false,
                'message' => 'Please provide a valid web URL (e.g. Pinterest, Shopify, Daraz, etc.).',
            ];
        }

        $isPinterest = (bool) preg_match('/(pinterest\.com|pin\.it)/i', $url);

        if ($isPinterest) {
            $scraped = $this->scrapePinterestFast($url);
            $effectiveUrl = $scraped['effective_url'];
        } else {
            $fetchResult = $this->fetchUrlContent($url);
            if (!$fetchResult['success']) {
                return [
                    'success' => false,
                    'message' => 'Could not access the provided URL: ' . $fetchResult['error'],
                ];
            }
            $effectiveUrl = $fetchResult['effective_url'];
            $scraped = $this->scrapeGenericWeb($effectiveUrl, $fetchResult['html']);
        }

        // Download and filter high-quality images
        $downloadedImages = $this->downloadHighQualityImages($scraped['image_candidates']);

        if (empty($downloadedImages)) {
            return [
                'success' => false,
                'message' => 'Could not extract high-quality product images from this link. Please verify the URL.',
            ];
        }

        $primaryImage = $downloadedImages[0];
        $galleryImages = array_slice($downloadedImages, 1);

        // Generate structured product attributes via Gemini AI
        $categories = Category::all(['id', 'name', 'slug']);
        $aiData = $this->generateProductDetailsWithGemini($effectiveUrl, $scraped, $categories);

        // Category fallback
        $categoryId = $aiData['category_id'] ?? null;
        if (!$categoryId || !Category::where('id', $categoryId)->exists()) {
            $fallback = Category::where('slug', 'tote-bags')->orWhere('slug', 'handbags')->first() ?? Category::first();
            $categoryId = $fallback?->id;
            $aiData['category_name'] = $fallback?->name ?? 'Handbags';
        }

        $sku = 'MH-AI-' . strtoupper(Str::random(4));

        return [
            'success' => true,
            'source_url' => $effectiveUrl,
            'is_pinterest' => $isPinterest,
            'data' => [
                'title' => $aiData['title'] ?? ($scraped['title'] ?: 'Moutoshi Aesthetic Handcrafted Bag'),
                'category_id' => $categoryId,
                'category_name' => $aiData['category_name'] ?? 'Tote Bags',
                'price' => (float) ($aiData['price'] ?? 850),
                'compare_at_price' => (float) ($aiData['compare_at_price'] ?? 1250),
                'stock' => 50,
                'sku' => $sku,
                'brand' => $aiData['brand'] ?? 'Moutoshi',
                'variants' => $aiData['variants'] ?? 'Off-White, Black, Beige',
                'short_description' => $aiData['short_description'] ?? 'Artisanal handcrafted bag designed with aesthetic charm and practical elegance.',
                'description' => $aiData['description'] ?? 'Aesthetic bag crafted with premium quality materials, sturdy stitching, and spacious interior compartments for everyday styling.',
                'primary_image_path' => $primaryImage['path'],
                'primary_image_url' => $primaryImage['url'],
                'primary_image_width' => $primaryImage['width'],
                'primary_image_height' => $primaryImage['height'],
                'primary_image_size_kb' => round($primaryImage['bytes'] / 1024, 1),
                'gallery_images' => $galleryImages,
                'is_featured' => true,
                'is_sale' => true,
                'is_new' => true,
                'is_active' => true,
                'focus_keyword' => $aiData['focus_keyword'] ?? Str::lower($aiData['title'] ?? 'canvas tote bag bangladesh'),
                'meta_title' => $aiData['meta_title'] ?? null,
                'meta_description' => $aiData['meta_description'] ?? null,
                'meta_keywords' => $aiData['meta_keywords'] ?? 'tote bag, canvas tote bag bangladesh, ladies handbag bd, moutoshi handbag',
            ],
        ];
    }

    /**
     * Pinterest fast scraper using oEmbed + resolution upgrade (under 1 second).
     */
    protected function scrapePinterestFast(string $url): array
    {
        $effectiveUrl = $url;
        $title = '';
        $description = '';
        $author = '';
        $imageCandidates = [];

        // If short link pin.it, resolve destination URL fast
        if (stripos($url, 'pin.it') !== false) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_NOBODY, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
            curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
            curl_setopt($ch, CURLOPT_TIMEOUT, 4);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_exec($ch);
            $effectiveUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL) ?: $url;
            curl_close($ch);
        }

        // Extract Pin ID from URL
        $pinId = null;
        if (preg_match('/(?:pin\/|pinId=|\/)([0-9]{10,25})/i', $effectiveUrl, $mPin)) {
            $pinId = $mPin[1];
        }

        if ($pinId) {
            $oembedUrl = "https://www.pinterest.com/oembed.json?url=" . urlencode("https://www.pinterest.com/pin/$pinId/");
            $ch = curl_init($oembedUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
            curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
            curl_setopt($ch, CURLOPT_TIMEOUT, 6);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $oembedRes = curl_exec($ch);
            curl_close($ch);

            $oembed = json_decode((string) $oembedRes, true);
            if (!empty($oembed)) {
                $rawTitle = trim($oembed['title'] ?? '');
                if ($rawTitle && strlen($rawTitle) > 3) {
                    $title = $rawTitle;
                }
                $author = trim($oembed['author_name'] ?? '');
                if (!empty($oembed['thumbnail_url'])) {
                    $thumb = $oembed['thumbnail_url'];
                    $imageCandidates[] = preg_replace('/\/[0-9]+x\//', '/originals/', $thumb);
                    $imageCandidates[] = preg_replace('/\/[0-9]+x\//', '/1200x/', $thumb);
                    $imageCandidates[] = preg_replace('/\/[0-9]+x\//', '/736x/', $thumb);
                    $imageCandidates[] = $thumb;
                }
            }
        }

        // Fetch SSR HTML to extract all multiple photos, carousel slides, and original HD assets
        $ch = curl_init($effectiveUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36');
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        curl_setopt($ch, CURLOPT_TIMEOUT, 6);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $html = (string) curl_exec($ch);
        curl_close($ch);

        if ($html) {
            if (empty($title) && preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
                $rawTitle = trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
                $cleanTitle = preg_replace('/\s*\|\s*Pinterest.*$/i', '', $rawTitle);
                if ($cleanTitle && strlen($cleanTitle) > 3) {
                    $title = $cleanTitle;
                }
            }

            // 1. Parse __PWS_DATA__ JSON for Carousel / Story / Multi-image Pin data
            if (preg_match('/<script[^>]*id=["\']__PWS_DATA__[^>]*>(.*?)<\/script>/is', $html, $mJson)) {
                $pwsData = json_decode($mJson[1], true);
                if (is_array($pwsData)) {
                    array_walk_recursive($pwsData, function ($val, $key) use (&$imageCandidates) {
                        if (is_string($val) && str_contains($val, 'i.pinimg.com') && preg_match('/\.(jpg|jpeg|png|webp)/i', $val)) {
                            if (!preg_match('/(avatar|profile|badge|75x75|30x30|60x60)/i', $val)) {
                                $imageCandidates[] = preg_replace('/\/[0-9]+x\//', '/originals/', $val);
                                $imageCandidates[] = preg_replace('/\/[0-9]+x\//', '/1200x/', $val);
                                $imageCandidates[] = preg_replace('/\/[0-9]+x\//', '/736x/', $val);
                            }
                        }
                    });
                }
            }

            // 2. Extract all unique Pin image hashes directly from HTML
            if (preg_match_all('#https?://i\.pinimg\.com/(?:originals|[0-9]+x|736x|1200x)/([a-f0-9]{2}/[a-f0-9]{2}/[a-f0-9]{2}/[a-f0-9]{32}\.(?:jpg|png|webp))#i', $html, $mHashes)) {
                foreach (array_unique($mHashes[1]) as $hash) {
                    $imageCandidates[] = "https://i.pinimg.com/originals/$hash";
                    $imageCandidates[] = "https://i.pinimg.com/1200x/$hash";
                    $imageCandidates[] = "https://i.pinimg.com/736x/$hash";
                }
            }

            // 3. Fallback og:image
            if (preg_match_all('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\'](.*?)["\']/i', $html, $mOg)) {
                foreach ($mOg[1] as $ogImg) {
                    $imageCandidates[] = preg_replace('/\/[0-9]+x\//', '/originals/', $ogImg);
                    $imageCandidates[] = preg_replace('/\/[0-9]+x\//', '/736x/', $ogImg);
                    $imageCandidates[] = $ogImg;
                }
            }
        }

        return [
            'effective_url' => $effectiveUrl,
            'title' => $title,
            'description' => $description,
            'author' => $author,
            'brand' => $author,
            'image_candidates' => array_values(array_unique(array_filter($imageCandidates))),
        ];
    }

    /**
     * Create Product directly from imported data.
     */
    public function createProductFromData(array $data): Product
    {
        $title = $data['title'] ?? 'Moutoshi Imported Bag';
        $slug = Str::slug($title);
        $count = Product::where('slug', 'like', "{$slug}%")->count();
        if ($count > 0) {
            $slug = "{$slug}-" . ($count + 1);
        }

        $product = Product::create([
            'title' => $title,
            'slug' => $slug,
            'category_id' => $data['category_id'] ?? null,
            'sku' => $data['sku'] ?? ('MH-AI-' . strtoupper(Str::random(4))),
            'price' => $data['price'] ?? 850,
            'compare_at_price' => $data['compare_at_price'] ?? null,
            'stock' => $data['stock'] ?? 50,
            'primary_image' => $data['primary_image_path'] ?? null,
            'short_description' => $data['short_description'] ?? null,
            'description' => $data['description'] ?? null,
            'is_featured' => !empty($data['is_featured']),
            'is_sale' => !empty($data['is_sale']),
            'is_new' => !empty($data['is_new']),
            'is_active' => $data['is_active'] ?? true,
            'focus_keyword' => $data['focus_keyword'] ?? null,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'meta_keywords' => $data['meta_keywords'] ?? null,
        ]);

        if (empty($product->meta_title) || empty($product->meta_description)) {
            $seoDefaults = app(SeoService::class)->generateProductSeoDefaults($product);
            $product->update([
                'focus_keyword' => $product->focus_keyword ?: $seoDefaults['focus_keyword'],
                'meta_title' => $product->meta_title ?: $seoDefaults['meta_title'],
                'meta_description' => $product->meta_description ?: $seoDefaults['meta_description'],
                'meta_keywords' => $product->meta_keywords ?: $seoDefaults['meta_keywords'],
            ]);
        }

        // Attach gallery images
        if (!empty($data['gallery_images']) && is_array($data['gallery_images'])) {
            $sort = 1;
            foreach ($data['gallery_images'] as $img) {
                $imgPath = is_array($img) ? ($img['path'] ?? null) : $img;
                if ($imgPath) {
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_url' => $imgPath,
                        'is_primary' => false,
                        'sort_order' => $sort++,
                    ]);
                }
            }
        }

        // Attach variants
        if (!empty($data['variants'])) {
            $variants = is_array($data['variants']) ? $data['variants'] : explode(',', (string) $data['variants']);
            foreach ($variants as $var) {
                $var = trim($var);
                if ($var) {
                    ProductVariant::create([
                        'product_id' => $product->id,
                        'name' => $var,
                        'stock' => 15,
                    ]);
                }
            }
        }

        return $product;
    }

    /**
     * Fetch generic web URL content.
     */
    protected function fetchUrlContent(string $url): array
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'Accept-Language: en-US,en;q=0.9',
        ]);
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        curl_setopt($ch, CURLOPT_TIMEOUT, 6);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_ENCODING, '');

        $html = curl_exec($ch);
        $err = curl_error($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $effectiveUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL) ?: $url;
        curl_close($ch);

        if ($err || $code >= 400 || !$html) {
            return [
                'success' => false,
                'error' => $err ?: "Server returned HTTP $code",
            ];
        }

        return [
            'success' => true,
            'html' => $html,
            'effective_url' => $effectiveUrl,
        ];
    }

    /**
     * Generic E-Commerce Web Scraper (Shopify, Daraz, Amazon, Zara, WooCommerce, etc.)
     */
    protected function scrapeGenericWeb(string $url, string $html): array
    {
        $title = '';
        $description = '';
        $brand = '';
        $price = null;
        $imageCandidates = [];

        // 1. JSON-LD Schema
        if (preg_match_all('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $matches)) {
            foreach ($matches[1] as $jsonStr) {
                $data = json_decode($jsonStr, true);
                if (is_array($data)) {
                    $this->parseJsonLd($data, $title, $description, $brand, $price, $imageCandidates);
                }
            }
        }

        // 2. OpenGraph & Meta Tags (extract ALL og:image tags)
        if (empty($title) && preg_match('/<meta property="og:title" content="([^"]+)"/i', $html, $m)) {
            $title = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
        }
        if (empty($description) && preg_match('/<meta property="og:description" content="([^"]+)"/i', $html, $m)) {
            $description = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
        }
        if (preg_match_all('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\'](.*?)["\']/i', $html, $mOg)) {
            foreach ($mOg[1] as $img) {
                $imageCandidates[] = $this->upgradeImageUrlToHighRes($this->resolveAbsoluteUrl($img, $url));
            }
        }
        if (preg_match_all('/<meta[^>]+name=["\']twitter:image["\'][^>]+content=["\'](.*?)["\']/i', $html, $mTw)) {
            foreach ($mTw[1] as $img) {
                $imageCandidates[] = $this->upgradeImageUrlToHighRes($this->resolveAbsoluteUrl($img, $url));
            }
        }

        // 3. Shopify / WooCommerce / E-Commerce Embedded JSON Product Images
        if (preg_match_all('/"(?:images|media)"\s*:\s*\[([^\]]+)\]/is', $html, $mJsonImages)) {
            foreach ($mJsonImages[1] as $chunk) {
                if (preg_match_all('/["\']((?:https?:|\/\/)[^"\'\s<>]+\.(?:jpg|jpeg|png|webp)[^"\'\s<>]*)["\']/i', $chunk, $mUrls)) {
                    foreach ($mUrls[1] as $candUrl) {
                        $candUrl = stripslashes($candUrl);
                        $imageCandidates[] = $this->upgradeImageUrlToHighRes($this->resolveAbsoluteUrl($candUrl, $url));
                    }
                }
            }
        }

        // HTML Fallback for Title
        if (empty($title)) {
            if (preg_match('/<h1[^>]*>(.*?)<\/h1>/is', $html, $m)) {
                $title = trim(strip_tags($m[1]));
            } elseif (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
                $title = trim(strip_tags($m[1]));
            }
        }

        // HTML Fallback for Description
        if (empty($description) && preg_match('/<meta name="description" content="([^"]+)"/i', $html, $m)) {
            $description = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
        }

        // 4. Extract High-Res Images from srcset and data-srcset attributes
        if (preg_match_all('/(?:srcset|data-srcset)=["\']([^"\']+)["\']/i', $html, $srcsets)) {
            foreach ($srcsets[1] as $set) {
                $parts = array_map('trim', explode(',', $set));
                foreach ($parts as $p) {
                    $pUrl = preg_split('/\s+/', trim($p))[0] ?? '';
                    if ($pUrl && preg_match('/\.(jpg|jpeg|png|webp)/i', $pUrl)) {
                        if (!preg_match('/(logo|icon|badge|avatar|sprite)/i', $pUrl)) {
                            $imageCandidates[] = $this->upgradeImageUrlToHighRes($this->resolveAbsoluteUrl($pUrl, $url));
                        }
                    }
                }
            }
        }

        // 5. Find high-res images in <img> tags with zoom / high-res / gallery attributes
        if (preg_match_all('/<img[^>]+(?:data-zoom-image|data-zoom|data-large_image|data-large|data-high-res|data-master|data-full|data-original|data-src|src)=["\']([^"\']+\.(jpg|jpeg|png|webp)[^"\']*)["\']/i', $html, $imgMatches)) {
            foreach ($imgMatches[1] as $src) {
                if (preg_match('/(logo|icon|badge|avatar|sprite)/i', $src)) continue;
                $imageCandidates[] = $this->upgradeImageUrlToHighRes($this->resolveAbsoluteUrl($src, $url));
            }
        }

        return [
            'effective_url' => $url,
            'title' => $title,
            'description' => $description,
            'author' => $brand,
            'brand' => $brand,
            'price' => $price,
            'image_candidates' => array_values(array_unique(array_filter($imageCandidates))),
        ];
    }

    /**
     * Recursively parse schema.org Product data
     */
    protected function parseJsonLd(array $data, string &$title, string &$desc, string &$brand, &$price, array &$images): void
    {
        $type = $data['@type'] ?? '';
        if (is_array($type)) $type = implode(' ', $type);

        if (stripos($type, 'Product') !== false) {
            if (empty($title) && !empty($data['name'])) $title = $data['name'];
            if (empty($desc) && !empty($data['description'])) $desc = $data['description'];
            if (empty($brand) && !empty($data['brand']['name'])) $brand = $data['brand']['name'];
            
            if (!empty($data['image'])) {
                if (is_string($data['image'])) {
                    $images[] = $this->upgradeImageUrlToHighRes($data['image']);
                } elseif (is_array($data['image'])) {
                    foreach ($data['image'] as $im) {
                        if (is_string($im)) {
                            $images[] = $this->upgradeImageUrlToHighRes($im);
                        } elseif (is_array($im) && !empty($im['url'])) {
                            $images[] = $this->upgradeImageUrlToHighRes($im['url']);
                        }
                    }
                }
            }

            if (!empty($data['offers'])) {
                $offers = isset($data['offers'][0]) ? $data['offers'][0] : $data['offers'];
                if (!empty($offers['price'])) $price = (float) $offers['price'];
            }
        }

        foreach ($data as $v) {
            if (is_array($v)) {
                $this->parseJsonLd($v, $title, $desc, $brand, $price, $images);
            }
        }
    }

    /**
     * Automatically upgrade image URLs from major platforms (Shopify, WordPress, Pinterest, Daraz) to original uncompressed high resolution.
     */
    protected function upgradeImageUrlToHighRes(string $url): string
    {
        $url = trim($url);

        // Shopify: upgrade _100x100, _300x, _small, _medium, _compact, _large, _grande to _2048x2048
        if (str_contains($url, 'cdn.shopify.com')) {
            $url = preg_replace('/_(?:[0-9]+x[0-9]*|small|medium|compact|large|grande|pico|icon)(\.(?:jpg|jpeg|png|webp))/i', '_2048x2048$1', $url);
        }
        // WordPress/WooCommerce: strip -300x300, -768x768 thumbnail dimensions before extension
        elseif (preg_match('/-[0-9]+x[0-9]+(\.(?:jpg|jpeg|png|webp))(?:\?.*)?$/i', $url)) {
            $url = preg_replace('/-[0-9]+x[0-9]+(\.(?:jpg|jpeg|png|webp))/i', '$1', $url);
        }
        // Pinterest: upgrade /[0-9]+x/ to /originals/
        elseif (str_contains($url, 'pinimg.com')) {
            $url = preg_replace('/\/[0-9]+x\//i', '/originals/', $url);
        }
        // AliExpress / Daraz / Lazada
        elseif (preg_match('/_[0-9]+x[0-9]+(\.(?:jpg|jpeg|png|webp))(?:\?.*)?$/i', $url)) {
            $url = preg_replace('/_[0-9]+x[0-9]+(\.(?:jpg|jpeg|png|webp))/i', '$1', $url);
        }

        return $url;
    }

    /**
     * Convert relative image URLs to absolute
     */
    protected function resolveAbsoluteUrl(string $src, string $baseUrl): string
    {
        if (str_starts_with($src, '//')) return 'https:' . $src;
        if (str_starts_with($src, 'http://') || str_starts_with($src, 'https://')) return $src;

        $parsed = parse_url($baseUrl);
        $scheme = $parsed['scheme'] ?? 'https';
        $host = $parsed['host'] ?? '';

        if (str_starts_with($src, '/')) {
            return "{$scheme}://{$host}{$src}";
        }

        return "{$scheme}://{$host}/" . ltrim($src, '/');
    }

    /**
     * Download candidate images and verify high resolution (>= 300x300 px) with content deduplication.
     */
    public function downloadHighQualityImages(array $candidates): array
    {
        $downloaded = [];
        $seenContentHashes = [];

        foreach ($candidates as $imgUrl) {
            if (count($downloaded) >= 8) break;

            $ch = curl_init($imgUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
            curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
            curl_setopt($ch, CURLOPT_TIMEOUT, 6);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $binary = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode !== 200 || !$binary || strlen($binary) < 5000) {
                continue;
            }

            // Content hash deduplication to prevent duplicate images of different URL variations
            $contentHash = md5($binary);
            if (isset($seenContentHashes[$contentHash])) {
                continue;
            }

            $imgInfo = @getimagesizefromstring($binary);
            if (!$imgInfo) continue;

            $width = $imgInfo[0];
            $height = $imgInfo[1];
            $mime = $imgInfo['mime'] ?? '';

            // Ensure High Quality (minimum 300x300 px)
            if ($width < 300 || $height < 300) {
                continue;
            }

            $seenContentHashes[$contentHash] = true;

            $ext = match ($mime) {
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'jpg',
            };

            $filename = 'ai_import_' . now()->format('Ymd_His') . '_' . Str::random(6) . '.' . $ext;
            $relativeDir = 'products';
            $relativePath = $relativeDir . '/' . $filename;

            // 1. Save to standard Laravel Storage (storage/app/public/products/...)
            Storage::disk('public')->put($relativePath, $binary);

            // 2. Also save directly to public/uploads/products/ (guaranteed direct HTTP access on cPanel)
            $uploadsDir = public_path('uploads/products');
            if (!is_dir($uploadsDir)) {
                @mkdir($uploadsDir, 0755, true);
            }
            @file_put_contents($uploadsDir . '/' . $filename, $binary);

            // 3. If public/storage is a real folder (not symlink on cPanel), write there too
            if (!is_link(public_path('storage'))) {
                $publicStorageDir = public_path('storage/products');
                if (!is_dir($publicStorageDir)) {
                    @mkdir($publicStorageDir, 0755, true);
                }
                if (is_dir($publicStorageDir)) {
                    @file_put_contents($publicStorageDir . '/' . $filename, $binary);
                }
            }

            $downloaded[] = [
                'path' => $relativePath,
                'url' => asset('storage/' . $relativePath),
                'width' => $width,
                'height' => $height,
                'mime' => $mime,
                'bytes' => strlen($binary),
            ];
        }

        // Sort so the highest resolution image is primary (#0), and others are gallery
        usort($downloaded, function ($a, $b) {
            return ($b['width'] * $b['height']) <=> ($a['width'] * $a['height']);
        });

        return $downloaded;
    }

    /**
     * Call Google Gemini API to structure the product into Moutoshi format.
     */
    protected function generateProductDetailsWithGemini(string $url, array $scraped, $categories): array
    {
        $categoriesList = $categories->map(fn($c) => "- ID {$c->id}: {$c->name} ({$c->slug})")->implode("\n");

        $prompt = "You are a senior fashion merchandiser for 'Moutoshi Handbag' (website: moutoshihandbag.shop), an elegant aesthetic boutique selling handcrafted botanical canvas totes, utility bags, shoulder bags, and luxury handbags in Bangladesh.
A product link was imported:
URL: {$url}
Raw Title: " . ($scraped['title'] ?: 'Aesthetic Handcrafted Handbag') . "
Raw Brand/Author: " . ($scraped['brand'] ?: ($scraped['author'] ?: 'Moutoshi')) . "
Raw Description: " . ($scraped['description'] ?: 'High quality aesthetic handbag with premium stitching and interior pockets.') . "

Available Categories in Store:
{$categoriesList}

Task:
Generate a high-converting, professional e-commerce product entry.
- Title: Catchy, aesthetic title in English (e.g. 'Moutoshi Wildflower Embroidered Canvas Tote Bag').
- Category: Select the best matching category from the available store categories list. Return both its numeric category_id and its category_name.
- Pricing in Bangladeshi Taka (৳):
  - Canvas totes typically 750 to 950 BDT.
  - Utility/Multi-pocket bags 850 to 1150 BDT.
  - Shoulder / Leather / Duo sets 1150 to 1650 BDT.
  - Compare price (MRP) should be 30-45% higher than sale price.
- Brand: 'Moutoshi' (or keep original luxury brand if well-known).
- Variants: 2 to 4 comma-separated stylish color names (e.g. 'Off-White, Olive Green, Classic Black').
- Short Description: 1 to 2 engaging sentences highlighting style and practicality.
- Description: Detailed, structured product copy with features, materials (heavy-duty canvas, metal zippers), pocket compartments, and styling tips.
- SEO Fields (for Google Bangladesh ranking on tote bag & handbag searches):
  - focus_keyword: Primary Bangladesh search keyword (e.g. 'embroidered canvas tote bag bangladesh').
  - meta_title: Under 65 chars including product type and 'Moutoshi Handbag BD'.
  - meta_description: Under 155 chars including price in BDT, key material, and Cash on Delivery across Bangladesh.
  - meta_keywords: Comma-separated keywords including 'tote bag', 'tote bag bangladesh', category, and product style.

Return ONLY a valid JSON object matching this exact schema:
{
  \"title\": \"String\",
  \"category_id\": Number,
  \"category_name\": \"String\",
  \"price\": Number,
  \"compare_at_price\": Number,
  \"brand\": \"String\",
  \"variants\": \"String\",
  \"short_description\": \"String\",
  \"description\": \"String\",
  \"focus_keyword\": \"String\",
  \"meta_title\": \"String\",
  \"meta_description\": \"String\",
  \"meta_keywords\": \"String\"
}";

        $json = $this->callGeminiJson($prompt, 0.4);
        if (is_array($json) && !empty($json['title'])) {
            return $json;
        }

        // Fallback default if AI endpoints are all unreachable
        $title = $scraped['title'] ?: 'Moutoshi Aesthetic Handcrafted Bag';
        return [
            'title' => $title,
            'category_id' => 2,
            'category_name' => 'Tote Bags',
            'price' => 850,
            'compare_at_price' => 1250,
            'brand' => 'Moutoshi',
            'variants' => 'Off-White, Black, Beige',
            'short_description' => 'Aesthetic handcrafted bag designed for everyday elegance and versatile functionality.',
            'description' => 'Crafted with premium high-density canvas and reinforced stitching, this versatile bag is perfect for university, work, and casual weekend outings.',
        ];
    }

    /**
     * Call Gemini API across configured fallback models and return decoded JSON array.
     */
    public function callGeminiJson(string $prompt, float $temperature = 0.4): ?array
    {
        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature' => $temperature,
            ]
        ];

        // Attempt models with automatic fallback
        foreach ($this->models as $model) {
            $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($this->apiKey);

            $ch = curl_init($apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
            ]);
            curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
            curl_setopt($ch, CURLOPT_TIMEOUT, 8);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $res = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200 && $res) {
                $decoded = json_decode($res, true);
                $text = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
                if ($text) {
                    $json = json_decode($text, true);
                    if (is_array($json)) {
                        return $json;
                    }
                }
            } else {
                Log::warning("Gemini AI model {$model} returned HTTP {$httpCode}: " . substr((string) $res, 0, 200));
            }
        }

        return null;
    }

    /**
     * Test Gemini API Connection
     */
    public function testConnection(?string $key = null): array
    {
        $apiKey = $key ?: $this->apiKey;
        $payload = json_encode([
            'contents' => [
                ['parts' => [['text' => 'Respond in JSON: {"status": "ok", "app": "Moutoshi Handbag"}']]]
            ],
            'generationConfig' => ['responseMimeType' => 'application/json']
        ]);

        foreach ($this->models as $model) {
            $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);
            $ch = curl_init($apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
            curl_setopt($ch, CURLOPT_TIMEOUT, 6);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $res = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200) {
                return [
                    'success' => true,
                    'model' => $model,
                    'message' => "Gemini AI connection successful using model: {$model}.",
                ];
            }
        }

        return [
            'success' => false,
            'message' => "Could not connect to Google Gemini API. Please verify the API key.",
        ];
    }
}
