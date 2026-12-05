<?php

namespace App\Services;

use App\Models\Category;
use App\Models\FacebookSyncLog;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FacebookPageSyncService
{
    protected string $graphVersion = 'v21.0';
    protected string $graphBase = 'https://graph.facebook.com';

    public function __construct(
        protected ProductAiImportService $aiService
    ) {}

    /**
     * Load active Facebook sync configuration from settings.
     */
    public function getConfig(): array
    {
        return [
            'enabled' => Setting::get('fb_sync_enabled', '1') === '1',
            'app_id' => trim((string) Setting::get('fb_app_id', '2115193625848507')),
            'app_secret' => trim((string) Setting::get('fb_app_secret', '')),
            'page_id' => trim((string) Setting::get('fb_page_id', '316458661552447')),
            'page_access_token' => trim((string) Setting::get('fb_page_access_token', '')),
            'webhook_verify_token' => trim((string) Setting::get('fb_webhook_verify_token', '')),
            'filter_mode' => Setting::get('fb_filter_mode', 'product_only'), // product_only | all_posts
            'default_status' => Setting::get('fb_default_status', 'active'),   // active | draft
        ];
    }

    /**
     * Test connection with the configured Facebook Page Access Token.
     */
    public function testConnection(?array $override = null): array
    {
        $config = array_merge($this->getConfig(), array_filter($override ?? [], fn ($v) => $v !== null && $v !== ''));

        if (empty($config['page_id']) || empty($config['page_access_token'])) {
            return [
                'success' => false,
                'message' => 'Facebook Page ID and Page Access Token are required.',
            ];
        }

        $res = $this->graphGet("/{$config['page_id']}", [
            'fields' => 'id,name,link,fan_count',
            'access_token' => $config['page_access_token'],
        ]);

        if (!$res['success']) {
            return [
                'success' => false,
                'message' => $res['error'] ?? 'Could not connect to Facebook Graph API.',
            ];
        }

        $page = $res['data'];
        $expiresLabel = 'Unknown';

        if (!empty($config['app_id']) && !empty($config['app_secret'])) {
            $dbg = $this->graphGet('/debug_token', [
                'input_token' => $config['page_access_token'],
                'access_token' => "{$config['app_id']}|{$config['app_secret']}",
            ]);
            if ($dbg['success'] && isset($dbg['data']['data'])) {
                $exp = (int) ($dbg['data']['data']['expires_at'] ?? -1);
                $expiresLabel = $exp === 0
                    ? 'Never Expires (Permanent Page Token)'
                    : date('Y-m-d H:i', $exp);
            }
        }

        return [
            'success' => true,
            'page_id' => $page['id'] ?? $config['page_id'],
            'page_name' => $page['name'] ?? 'Facebook Page',
            'page_link' => $page['link'] ?? null,
            'token_expiry' => $expiresLabel,
            'message' => "Connected to Facebook Page '{$page['name']}' (ID: {$page['id']}). Token Status: {$expiresLabel}.",
        ];
    }

    /**
     * Exchange a short-lived User Token for a Never-Expiring Page Access Token.
     */
    public function exchangeForNeverExpiringToken(string $userToken, string $appId, string $appSecret, string $preferredPageId = ''): array
    {
        $exRes = $this->graphGet('/oauth/access_token', [
            'grant_type' => 'fb_exchange_token',
            'client_id' => $appId,
            'client_secret' => $appSecret,
            'fb_exchange_token' => $userToken,
        ]);

        if (!$exRes['success'] || empty($exRes['data']['access_token'])) {
            return [
                'success' => false,
                'message' => $exRes['error'] ?? 'Failed to exchange short-lived token. Make sure App ID, App Secret, and User Token are valid.',
            ];
        }

        $longUserToken = $exRes['data']['access_token'];

        $accountsRes = $this->graphGet('/me/accounts', [
            'fields' => 'id,name,link,access_token',
            'access_token' => $longUserToken,
        ]);

        if (!$accountsRes['success'] || empty($accountsRes['data']['data'])) {
            return [
                'success' => false,
                'message' => $accountsRes['error'] ?? 'No managed Facebook Pages found on this account.',
            ];
        }

        $pages = $accountsRes['data']['data'];
        $selectedPage = null;

        if ($preferredPageId) {
            foreach ($pages as $p) {
                if ((string) $p['id'] === (string) $preferredPageId) {
                    $selectedPage = $p;
                    break;
                }
            }
        }

        if (!$selectedPage) {
            $selectedPage = $pages[0];
        }

        return [
            'success' => true,
            'page_id' => $selectedPage['id'],
            'page_name' => $selectedPage['name'],
            'page_access_token' => $selectedPage['access_token'],
            'pages' => array_map(fn ($p) => ['id' => $p['id'], 'name' => $p['name']], $pages),
            'message' => "Generated Permanent (Never-Expiring) Page Token for '{$selectedPage['name']}' (ID: {$selectedPage['id']}).",
        ];
    }

    /**
     * Sync recent posts from the configured Facebook Page.
     */
    public function syncRecentPosts(int $limit = 10, bool $ignoreFilter = false): array
    {
        $config = $this->getConfig();

        if (empty($config['page_id']) || empty($config['page_access_token'])) {
            return [
                'success' => false,
                'message' => 'Facebook Page ID or Page Access Token is not configured in Store Settings.',
                'imported' => 0,
                'skipped' => 0,
                'already_synced' => 0,
                'failed' => 0,
                'details' => [],
            ];
        }

        $res = $this->graphGet("/{$config['page_id']}/published_posts", [
            'fields' => 'id,message,created_time,permalink_url,full_picture,attachments{media_type,type,target{id},media,url,subattachments{target{id},media,type,url}}',
            'limit' => max(1, min(25, $limit)),
            'access_token' => $config['page_access_token'],
        ]);

        if (!$res['success']) {
            return [
                'success' => false,
                'message' => $res['error'] ?? 'Failed to fetch Facebook Page posts.',
                'imported' => 0,
                'skipped' => 0,
                'already_synced' => 0,
                'failed' => 0,
                'details' => [],
            ];
        }

        $posts = $res['data']['data'] ?? [];
        $summary = [
            'success' => true,
            'imported' => 0,
            'skipped' => 0,
            'already_synced' => 0,
            'failed' => 0,
            'details' => [],
        ];

        foreach ($posts as $post) {
            $outcome = $this->processPost($post, $config, $ignoreFilter);
            $status = $outcome['status'] ?? 'failed';

            if (isset($summary[$status])) {
                $summary[$status]++;
            } else {
                $summary['failed']++;
            }

            $summary['details'][] = $outcome;
        }

        $summary['message'] = "Sync finished: {$summary['imported']} imported, {$summary['skipped']} skipped, {$summary['already_synced']} already synced, {$summary['failed']} failed.";

        return $summary;
    }

    /**
     * Sync a single Facebook post by ID (used by Real-Time Webhook).
     */
    public function syncSinglePostById(string $postId, bool $ignoreFilter = false): array
    {
        $config = $this->getConfig();

        if (empty($config['page_access_token'])) {
            return [
                'status' => 'failed',
                'fb_post_id' => $postId,
                'message' => 'Facebook Page Access Token is missing.',
            ];
        }

        $res = $this->graphGet("/{$postId}", [
            'fields' => 'id,message,created_time,permalink_url,full_picture,attachments{media_type,type,target{id},media,url,subattachments{target{id},media,type,url}}',
            'access_token' => $config['page_access_token'],
        ]);

        if (!$res['success'] || empty($res['data']['id'])) {
            return [
                'status' => 'failed',
                'fb_post_id' => $postId,
                'message' => $res['error'] ?? 'Could not fetch Facebook post details.',
            ];
        }

        return $this->processPost($res['data'], $config, $ignoreFilter);
    }

    /**
     * Process an individual Facebook post payload into a Moutoshi Product (or skip if non-product).
     */
    public function processPost(array $post, ?array $config = null, bool $ignoreFilter = false): array
    {
        $config ??= $this->getConfig();
        $postId = (string) ($post['id'] ?? '');
        $caption = trim((string) ($post['message'] ?? ''));
        $permalink = $post['permalink_url'] ?? null;
        $postedAt = !empty($post['created_time']) ? Carbon::parse($post['created_time']) : now();

        if ($postId === '') {
            return ['status' => 'failed', 'fb_post_id' => '', 'message' => 'Missing Facebook post ID.'];
        }

        // Prevent duplicate imports
        $existingProduct = Product::where('fb_post_id', $postId)->first();
        if ($existingProduct) {
            return [
                'status' => 'already_synced',
                'fb_post_id' => $postId,
                'product_id' => $existingProduct->id,
                'title' => $existingProduct->title,
                'message' => 'Already imported as product.',
            ];
        }

        $importedLog = FacebookSyncLog::where('fb_post_id', $postId)
            ->where('status', 'imported')
            ->first();
        if ($importedLog) {
            return [
                'status' => 'already_synced',
                'fb_post_id' => $postId,
                'title' => Str::limit($caption, 50),
                'message' => 'Already processed (imported).',
            ];
        }

        // Only skip previously skipped posts when AI product filter is still active;
        // switching to "all_posts" allows previously skipped photo posts to be imported.
        if (($config['filter_mode'] ?? 'product_only') === 'product_only' && !$ignoreFilter) {
            $skippedLog = FacebookSyncLog::where('fb_post_id', $postId)
                ->where('status', 'skipped')
                ->first();
            if ($skippedLog) {
                return [
                    'status' => 'already_synced',
                    'fb_post_id' => $postId,
                    'title' => Str::limit($caption, 50),
                    'message' => 'Already processed (skipped).',
                ];
            }
        }

        // Gather high-resolution image candidates from Facebook post
        $imageCandidates = $this->extractHighResPhotoUrls($post, $config['page_access_token']);
        if (empty($imageCandidates)) {
            $this->recordLog($postId, 'skipped', null, $permalink, $caption, 'Post has no image attachments.', $postedAt);
            return [
                'status' => 'skipped',
                'fb_post_id' => $postId,
                'title' => Str::limit($caption ?: 'Text-only post', 50),
                'message' => 'No image attachments found.',
            ];
        }

        // Analyze caption with Gemini AI (product detection + price/category/variants extraction)
        $categories = Category::all(['id', 'name', 'slug']);
        $aiResult = $this->analyzePostWithAi($caption, (string) $permalink, $categories);

        $isProduct = (bool) ($aiResult['is_product'] ?? true);
        if (!$isProduct && $config['filter_mode'] === 'product_only' && !$ignoreFilter) {
            $reason = $aiResult['skip_reason'] ?? 'AI identified this as a non-product post.';
            $this->recordLog($postId, 'skipped', null, $permalink, $caption, $reason, $postedAt);
            return [
                'status' => 'skipped',
                'fb_post_id' => $postId,
                'title' => Str::limit($caption ?: 'Non-product post', 50),
                'message' => $reason,
            ];
        }

        // Download and verify all high-resolution images locally
        $downloadedImages = $this->aiService->downloadHighQualityImages($imageCandidates);
        if (empty($downloadedImages)) {
            $this->recordLog($postId, 'failed', null, $permalink, $caption, 'Failed to download high-res images (>=300x300).', $postedAt);
            return [
                'status' => 'failed',
                'fb_post_id' => $postId,
                'title' => $aiResult['title'] ?? Str::limit($caption, 50),
                'message' => 'Could not download valid high-resolution images.',
            ];
        }

        $primaryImage = $downloadedImages[0];
        $galleryImages = array_slice($downloadedImages, 1);

        // Validate category fallback
        $categoryId = $aiResult['category_id'] ?? null;
        if (!$categoryId || !Category::where('id', $categoryId)->exists()) {
            $fallbackCat = Category::where('slug', 'tote-bags')->orWhere('slug', 'handbags')->first() ?? Category::first();
            $categoryId = $fallbackCat?->id;
        }

        $title = trim((string) ($aiResult['title'] ?? ''));
        if ($title === '') {
            $title = 'Moutoshi Handcrafted Canvas Bag';
        }

        $slug = Str::slug($title);
        if ($slug === '') {
            $slug = 'moutoshi-bag-' . Str::random(5);
        }
        $slugCount = Product::where('slug', 'like', "{$slug}%")->count();
        if ($slugCount > 0) {
            $slug = "{$slug}-" . ($slugCount + 1);
        }

        $price = (float) ($aiResult['price'] ?? 850);
        if ($price <= 0) {
            $price = 850;
        }
        $comparePrice = (float) ($aiResult['compare_at_price'] ?? round($price * 1.35, -1));
        if ($comparePrice <= $price) {
            $comparePrice = round($price * 1.35, -1);
        }

        $isActive = ($config['default_status'] ?? 'active') === 'active';

        $product = Product::create([
            'title' => $title,
            'slug' => $slug,
            'category_id' => $categoryId,
            'sku' => 'MH-FB-' . strtoupper(Str::random(4)),
            'price' => $price,
            'compare_at_price' => $comparePrice,
            'stock' => 50,
            'primary_image' => $primaryImage['path'],
            'fb_post_id' => $postId,
            'fb_permalink' => $permalink,
            'short_description' => $aiResult['short_description'] ?? Str::limit(strip_tags($caption), 160),
            'description' => $aiResult['description'] ?? nl2br(e($caption)),
            'is_featured' => true,
            'is_sale' => true,
            'is_new' => true,
            'is_active' => $isActive,
        ]);

        $seoDefaults = app(SeoService::class)->generateProductSeoDefaults($product);
        $product->update([
            'focus_keyword' => $seoDefaults['focus_keyword'],
            'meta_title' => $seoDefaults['meta_title'],
            'meta_description' => $seoDefaults['meta_description'],
            'meta_keywords' => $seoDefaults['meta_keywords'],
        ]);

        // Attach gallery images
        $sort = 1;
        foreach ($galleryImages as $gImg) {
            ProductImage::create([
                'product_id' => $product->id,
                'image_url' => $gImg['path'],
                'is_primary' => false,
                'sort_order' => $sort++,
            ]);
        }

        // Attach color variants
        $variantsRaw = $aiResult['variants'] ?? 'Off-White, Black, Beige';
        $variantNames = is_array($variantsRaw) ? $variantsRaw : explode(',', (string) $variantsRaw);
        foreach ($variantNames as $vName) {
            $vName = trim((string) $vName);
            if ($vName !== '') {
                ProductVariant::create([
                    'product_id' => $product->id,
                    'name' => $vName,
                    'color_code' => $this->guessColorHex($vName),
                    'stock' => 15,
                ]);
            }
        }

        $totalPhotos = count($downloadedImages);
        $statusLabel = $isActive ? 'Live' : 'Draft';
        $this->recordLog($postId, 'imported', $product->id, $permalink, $caption, "Imported ({$statusLabel}) with {$totalPhotos} HQ photo(s).", $postedAt);

        return [
            'status' => 'imported',
            'fb_post_id' => $postId,
            'product_id' => $product->id,
            'title' => $product->title,
            'images_count' => $totalPhotos,
            'is_active' => $isActive,
            'message' => "Imported '{$product->title}' ({$statusLabel}) with {$totalPhotos} high-res photo(s).",
        ];
    }

    /**
     * Extract highest-resolution image URLs from Facebook post attachments via /{photo_id}?fields=images.
     */
    protected function extractHighResPhotoUrls(array $post, string $pageToken): array
    {
        $items = [];

        foreach ($post['attachments']['data'] ?? [] as $att) {
            if (!empty($att['subattachments']['data'])) {
                foreach ($att['subattachments']['data'] as $sub) {
                    $type = $sub['type'] ?? '';
                    if ($type && !str_contains($type, 'photo') && empty($sub['media']['image'])) {
                        continue;
                    }
                    $items[] = [
                        'id' => $sub['target']['id'] ?? null,
                        'fallback' => $sub['media']['image']['src'] ?? null,
                    ];
                }
            } else {
                $mediaType = $att['media_type'] ?? ($att['type'] ?? '');
                if ($mediaType === 'video') {
                    continue;
                }
                $items[] = [
                    'id' => $att['target']['id'] ?? null,
                    'fallback' => $att['media']['image']['src'] ?? null,
                ];
            }
        }

        if (empty($items) && !empty($post['full_picture'])) {
            $items[] = ['id' => null, 'fallback' => $post['full_picture']];
        }

        $resolvedUrls = [];
        $seenIds = [];

        foreach ($items as $item) {
            if (count($resolvedUrls) >= 8) {
                break;
            }

            $pid = $item['id'];
            $chosen = null;

            if ($pid && !isset($seenIds[$pid])) {
                $seenIds[$pid] = true;
                $photoRes = $this->graphGet("/{$pid}", [
                    'fields' => 'images',
                    'access_token' => $pageToken,
                ]);
                if ($photoRes['success'] && !empty($photoRes['data']['images'])) {
                    $images = $photoRes['data']['images'];
                    usort($images, fn ($a, $b) => (($b['width'] ?? 0) * ($b['height'] ?? 0)) <=> (($a['width'] ?? 0) * ($a['height'] ?? 0)));
                    $chosen = $images[0]['source'] ?? null;
                }
            }

            if (!$chosen && !empty($item['fallback'])) {
                $chosen = $item['fallback'];
            }

            if ($chosen) {
                $resolvedUrls[] = $chosen;
            }
        }

        return array_values(array_unique($resolvedUrls));
    }

    /**
     * Classify and structure a Facebook Page post using Gemini AI.
     */
    protected function analyzePostWithAi(string $caption, string $permalink, $categories): array
    {
        $categoriesList = $categories->map(fn ($c) => "- ID {$c->id}: {$c->name} ({$c->slug})")->implode("\n");

        $prompt = "You are a senior e-commerce merchandiser for 'Moutoshi Handbag' (website: moutoshihandbag.shop) in Bangladesh.
A new post was fetched from the brand's official Facebook Page:
Post Permalink: {$permalink}
Post Caption (may be in Bengali, Banglish, or English):
\"\"\"
{$caption}
\"\"\"

Available Store Categories:
{$categoriesList}

Task:
1. Determine if this post is showcasing, promoting, or selling a bag/handbag/tote/wallet/backpack/fashion accessory (`is_product`).
   - Set `is_product` to false ONLY if the post is clearly unrelated to bags/fashion products (for example: pure nature/flower/garden trivia, personal status, holiday wish without any bag).
   - If the caption is empty or vague but from a bag store, or mentions bag/ব্যাগ/tote/কালার/অর্ডার/ফেব্রিক, set `is_product` to true.
2. If `is_product` is true, generate structured product fields:
   - `title`: Aesthetic, clean English e-commerce title starting with 'Moutoshi ' (e.g. 'Moutoshi Premium Embroidered Canvas Tote Bag').
   - `category_id` & `category_name`: Best match from Available Store Categories.
   - `price`: Extract the exact BDT price if written in the caption (convert Bengali numerals যেমন ৮৫০ -> 850). If no price is mentioned, estimate realistic Moutoshi pricing in BDT (Canvas totes: 750-950, Multi-pocket/utility: 850-1150, Shoulder/duo: 1150-1550).
   - `compare_at_price`: Regular price ~35% higher than `price`.
   - `variants`: Comma-separated color names translated to English if written in Bengali (e.g. 'Black, Off-White, Brown, Olive').
   - `short_description`: 1-2 engaging sentences in English summarizing the bag's highlights.
   - `description`: Detailed structured product copy incorporating real features from the caption (material/canvas fabric, inner pockets, washability, load capacity, customization note if mentioned).

Return ONLY valid JSON:
{
  \"is_product\": true,
  \"skip_reason\": \"\",
  \"title\": \"String\",
  \"category_id\": Number,
  \"category_name\": \"String\",
  \"price\": Number,
  \"compare_at_price\": Number,
  \"variants\": \"String\",
  \"short_description\": \"String\",
  \"description\": \"String\"
}";

        $json = $this->aiService->callGeminiJson($prompt, 0.3);
        if (is_array($json) && array_key_exists('is_product', $json)) {
            return $json;
        }

        // Heuristic fallback if Gemini is temporarily unavailable
        $bagRegex = '/(bag|tote|handbag|backpack|wallet|crossbody|canvas|ব্যাগ|টোট|পার্স|ক্যানভাস|ফেব্রিক|অর্ডার|কালার)/ui';
        $isProduct = $caption === '' || (bool) preg_match($bagRegex, $caption);

        // Extract BDT price from Bangla/English numerals if present (e.g. ৮৫০ টাকা / 850 tk)
        $normalizedCaption = strtr($caption, [
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        ]);
        $price = 850;
        if (preg_match('/(?:৳|tk|taka|bdt|price|দাম|প্রাইস|টাকা)[:\s\-]*([0-9]{3,5})|([0-9]{3,5})\s*(?:৳|tk|taka|bdt|টাকা)/ui', $normalizedCaption, $mPrice)) {
            $extracted = (int) ($mPrice[1] ?: $mPrice[2]);
            if ($extracted >= 100 && $extracted <= 50000) {
                $price = $extracted;
            }
        }

        return [
            'is_product' => $isProduct,
            'skip_reason' => $isProduct ? '' : 'Non-product post skipped (heuristic filter).',
            'title' => 'Moutoshi Handcrafted Aesthetic Canvas Bag',
            'category_id' => $categories->first()?->id ?? 1,
            'category_name' => $categories->first()?->name ?? 'Tote Bags',
            'price' => $price,
            'compare_at_price' => round($price * 1.35, -1),
            'variants' => 'Black, Off-White, Brown, Olive',
            'short_description' => Str::limit(preg_replace('/#\S+/', '', $caption), 150) ?: 'Handcrafted aesthetic canvas bag from Moutoshi Handbag.',
            'description' => nl2br(e($caption)),
        ];
    }

    protected function recordLog(
        string $postId,
        string $status,
        ?int $productId,
        ?string $permalink,
        string $caption,
        string $reason,
        Carbon $postedAt
    ): void {
        FacebookSyncLog::updateOrCreate(
            ['fb_post_id' => $postId],
            [
                'status' => $status,
                'product_id' => $productId,
                'fb_permalink' => $permalink,
                'caption_excerpt' => Str::limit($caption, 300),
                'reason' => Str::limit($reason, 250),
                'posted_at' => $postedAt,
            ]
        );
    }

    protected function guessColorHex(string $colorName): string
    {
        $lower = strtolower(trim($colorName));
        return match (true) {
            str_contains($lower, 'black') => '#1c1c1c',
            str_contains($lower, 'white') || str_contains($lower, 'cream') || str_contains($lower, 'ivory') => '#f5f2eb',
            str_contains($lower, 'beige') || str_contains($lower, 'khaki') => '#d8cbb8',
            str_contains($lower, 'brown') || str_contains($lower, 'mocha') || str_contains($lower, 'coffee') => '#6f4e37',
            str_contains($lower, 'olive') => '#556b2f',
            str_contains($lower, 'green') || str_contains($lower, 'sage') => '#4f7942',
            str_contains($lower, 'navy') || str_contains($lower, 'blue') => '#253c59',
            str_contains($lower, 'pink') || str_contains($lower, 'rose') => '#e4a0a8',
            str_contains($lower, 'maroon') || str_contains($lower, 'burgundy') || str_contains($lower, 'red') => '#7a1c24',
            str_contains($lower, 'yellow') || str_contains($lower, 'mustard') => '#d4a017',
            default => '#c9a66b',
        };
    }

    protected function graphGet(string $endpoint, array $query = []): array
    {
        $url = $this->graphBase . '/' . $this->graphVersion . '/' . ltrim($endpoint, '/');

        try {
            $response = Http::withoutVerifying()
                ->timeout(15)
                ->get($url, $query);

            $json = $response->json();

            if ($response->successful() && is_array($json) && empty($json['error'])) {
                return ['success' => true, 'data' => $json];
            }

            $errorMsg = $json['error']['message'] ?? ("Facebook Graph API HTTP {$response->status()}");
            return ['success' => false, 'error' => $errorMsg, 'data' => $json];
        } catch (\Throwable $e) {
            Log::error('Facebook Graph API call failed: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
