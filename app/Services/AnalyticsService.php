<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use App\Models\AnalyticsSession;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AnalyticsService
{
    /**
     * Funnel stage ordering for session progression.
     *
     * @var array<string, int>
     */
    protected const STAGE_ORDER = [
        'visit' => 1,
        'product_view' => 2,
        'add_to_cart' => 3,
        'checkout' => 4,
        'purchased' => 5,
    ];

    /**
     * Check if the user agent belongs to a known search/social crawler, HTTP client, uptime monitor, or automated scanner.
     */
    public function isBot(?string $userAgent): bool
    {
        $ua = trim((string) $userAgent);
        if ($ua === '') {
            return true;
        }

        return (bool) preg_match(
            '/(\bbot\b|googlebot|google-inspectiontool|google-extended|adsbot|mediapartners-google|bingbot|bingpreview|slurp|duckduckbot|duckduckgo|baiduspider|yandex|sogou|exabot|facebookexternalhit|facebot|meta-externalagent|meta-externalfetcher|facebookcatalog|twitterbot|rogerbot|linkedinbot|embedly|quora|pinterest|slackbot|discordbot|whatsapp|telegrambot|applebot|semrush|ahrefs|mj12bot|dotbot|petalbot|bytespider|dataforseo|barkrowler|gptbot|chatgpt-user|oai-searchbot|claudebot|claude-web|anthropic-ai|perplexitybot|ccbot|amazonbot|cohere-ai|diffbot|omgili|crawler|spider|scraper|headless|phantomjs|selenium|puppeteer|playwright|lighthouse|pagespeed|gtmetrix|uptimerobot|pingdom|statuscake|hetrixtools|betteruptime|site24x7|curl\/|wget\/|python-requests|python-urllib|httpx|aiohttp|go-http-client|axios\/|node-fetch|undici|guzzlehttp|okhttp|java\/|apache-httpclient|libwww-perl|postmanruntime|insomnia|zgrab|censys|shodan|masscan|nmap|nikto|sqlmap|nuclei|wpscan|acunetix|w3c_validator|feedfetcher)/i',
            $ua
        );
    }

    /**
     * Detect human-readable traffic source from referrer URL and UTM tags.
     */
    public function detectTrafficSource(?string $referrer, ?string $utmSource, string $currentHost = ''): string
    {
        $utm = Str::lower(trim((string) $utmSource));
        if ($utm !== '') {
            if (str_contains($utm, 'google')) {
                return 'Google Search';
            }
            if (str_contains($utm, 'facebook') || $utm === 'fb') {
                return 'Facebook';
            }
            if (str_contains($utm, 'instagram') || $utm === 'ig') {
                return 'Instagram';
            }
            if (str_contains($utm, 'tiktok')) {
                return 'TikTok';
            }
            if (str_contains($utm, 'youtube')) {
                return 'YouTube';
            }
            if (str_contains($utm, 'bing')) {
                return 'Bing Search';
            }
        }

        if ($referrer) {
            $refHost = Str::lower((string) parse_url($referrer, PHP_URL_HOST));
            $ownHost = Str::lower($currentHost);

            if ($refHost === '' || ($ownHost !== '' && ($refHost === $ownHost || str_ends_with($refHost, '.'.$ownHost)))) {
                return 'Direct';
            }
            if (str_contains($refHost, 'google.')) {
                return 'Google Search';
            }
            if (str_contains($refHost, 'bing.')) {
                return 'Bing Search';
            }
            if (str_contains($refHost, 'yahoo.')) {
                return 'Yahoo Search';
            }
            if (str_contains($refHost, 'duckduckgo.')) {
                return 'DuckDuckGo';
            }
            if (str_contains($refHost, 'facebook.com') || str_contains($refHost, 'fb.com') || str_contains($refHost, 'fb.me')) {
                return 'Facebook';
            }
            if (str_contains($refHost, 'instagram.com')) {
                return 'Instagram';
            }
            if (str_contains($refHost, 'youtube.com') || str_contains($refHost, 'youtu.be')) {
                return 'YouTube';
            }
            if (str_contains($refHost, 'tiktok.com')) {
                return 'TikTok';
            }
            if (str_contains($refHost, 'pinterest.')) {
                return 'Pinterest';
            }

            return 'Referral';
        }

        return 'Direct';
    }

    /**
     * Detect visitor device type from user agent.
     */
    public function detectDeviceType(?string $userAgent): string
    {
        if (! $userAgent) {
            return 'desktop';
        }
        if (preg_match('/(tablet|ipad|playbook|silk)|(android(?!.*mobi))/i', $userAgent)) {
            return 'tablet';
        }
        if (preg_match('/(mobile|iphone|ipod|android|blackberry|opera mini|iemobile|wpdesktop)/i', $userAgent)) {
            return 'mobile';
        }

        return 'desktop';
    }

    /**
     * Ensure an analytics session record exists and update attribution/activity.
     */
    public function touchSession(Request $request, ?string $stage = null): ?AnalyticsSession
    {
        if ((Auth::check() && Auth::user()?->is_admin) || $this->isBot($request->userAgent()) || ! $request->hasSession()) {
            return null;
        }

        try {
            $sessionId = (string) $request->session()->get('_analytics_sid', '');
            if ($sessionId === '') {
                $sessionId = (string) ($request->session()->getId() ?: Str::random(40));
                $request->session()->put('_analytics_sid', $sessionId);
            }

            $referrer = $request->headers->get('referer');
            $utmSource = $request->query('utm_source');
            $detectedSource = $this->detectTrafficSource($referrer, $utmSource, (string) $request->getHost());
            $path = '/'.ltrim($request->path(), '/');
            $ipAddress = trim((string) $request->ip());
            $userAgent = Str::limit((string) $request->userAgent(), 500, '');

            $session = AnalyticsSession::where('session_id', $sessionId)->first();

            // Deduplicate cookie-less / reset sessions from the same IP + User-Agent within 60 minutes
            if (! $session && $ipAddress !== '' && $userAgent !== '') {
                $session = AnalyticsSession::where('ip_address', $ipAddress)
                    ->where('user_agent', $userAgent)
                    ->where('last_activity_at', '>=', now()->subMinutes(60))
                    ->orderByDesc('last_activity_at')
                    ->first();

                if ($session) {
                    $request->session()->put('_analytics_sid', $session->session_id);
                }
            }

            $authCustomer = (Auth::check() && ! Auth::user()->is_admin) ? Auth::user() : null;
            $savedPhone = trim((string) $request->session()->get('customer_phone', ''));
            $resolvedPhone = $savedPhone !== '' ? $savedPhone : ($authCustomer?->phone ?: null);

            if (! $session) {
                $session = AnalyticsSession::create([
                    'session_id' => $sessionId,
                    'user_id' => $authCustomer?->id,
                    'customer_name' => $authCustomer?->name,
                    'customer_phone' => $resolvedPhone,
                    'customer_email' => $authCustomer?->email,
                    'landing_path' => Str::limit($path, 500, ''),
                    'referrer_url' => $referrer ? Str::limit($referrer, 1000, '') : null,
                    'traffic_source' => $detectedSource,
                    'utm_source' => $utmSource ? Str::limit((string) $utmSource, 120, '') : null,
                    'utm_medium' => $request->query('utm_medium') ? Str::limit((string) $request->query('utm_medium'), 120, '') : null,
                    'utm_campaign' => $request->query('utm_campaign') ? Str::limit((string) $request->query('utm_campaign'), 120, '') : null,
                    'device_type' => $this->detectDeviceType($request->userAgent()),
                    'ip_address' => $ipAddress ?: null,
                    'user_agent' => $userAgent,
                    'highest_stage' => $stage ?: 'visit',
                    'last_page_url' => Str::limit($path, 500, ''),
                    'last_activity_at' => now(),
                ]);

                return $session;
            }

            $updates = [
                'last_page_url' => Str::limit($path, 500, ''),
                'last_activity_at' => now(),
            ];

            if ($authCustomer) {
                $updates['user_id'] = $session->user_id ?: $authCustomer->id;
                $updates['customer_name'] = $session->customer_name ?: $authCustomer->name;
                $updates['customer_email'] = $session->customer_email ?: $authCustomer->email;
                if ($authCustomer->phone && ! $session->customer_phone) {
                    $updates['customer_phone'] = $authCustomer->phone;
                }
            }

            if ($savedPhone !== '' && ! $session->customer_phone) {
                $updates['customer_phone'] = $savedPhone;
            }

            if ($session->traffic_source === 'Direct' && $detectedSource !== 'Direct') {
                $updates['traffic_source'] = $detectedSource;
                if ($referrer) {
                    $updates['referrer_url'] = Str::limit($referrer, 1000, '');
                }
            }

            if ($stage !== null) {
                $currentRank = self::STAGE_ORDER[$session->highest_stage] ?? 1;
                $newRank = self::STAGE_ORDER[$stage] ?? 1;
                if ($newRank > $currentRank || $stage === 'checkout' || $stage === 'purchased') {
                    $updates['highest_stage'] = $stage;
                }
            }

            $session->update($updates);

            return $session->fresh();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Record a storefront page view and optional search query.
     */
    public function recordPageView(Request $request): void
    {
        $session = $this->touchSession($request);
        if (! $session) {
            return;
        }

        try {
            $path = '/'.ltrim($request->path(), '/');

            AnalyticsEvent::create([
                'session_id' => $session->session_id,
                'event_type' => 'page_view',
                'page_path' => Str::limit($path, 500, ''),
                'traffic_source' => $session->traffic_source,
                'created_at' => now(),
            ]);

            if ($request->filled('q')) {
                $queryText = Str::limit(trim((string) $request->query('q')), 255, '');
                if ($queryText !== '') {
                    AnalyticsEvent::create([
                        'session_id' => $session->session_id,
                        'event_type' => 'search',
                        'search_query' => $queryText,
                        'page_path' => Str::limit($path, 500, ''),
                        'traffic_source' => $session->traffic_source,
                        'created_at' => now(),
                    ]);
                }
            }
        } catch (\Throwable) {
        }
    }

    /**
     * Record a single product page view/click.
     */
    public function recordProductView(Request $request, Product $product): void
    {
        $session = $this->touchSession($request, 'product_view');
        if (! $session) {
            return;
        }

        try {
            AnalyticsEvent::create([
                'session_id' => $session->session_id,
                'event_type' => 'product_view',
                'product_id' => $product->id,
                'category_id' => $product->category_id,
                'page_path' => '/products/'.$product->slug,
                'traffic_source' => $session->traffic_source,
                'meta_json' => [
                    'title' => $product->title,
                    'price' => (float) $product->price,
                ],
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
        }
    }

    /**
     * Record an add-to-cart action and snapshot the session cart.
     *
     * @param  array<string, array<string, mixed>>  $cart
     */
    public function recordAddToCart(Request $request, Product $product, int $quantity, string $variant, array $cart): void
    {
        $session = $this->touchSession($request, 'add_to_cart');
        if (! $session) {
            return;
        }

        try {
            $subtotal = (float) collect($cart)->sum(fn (array $item): float => (float) ($item['price'] ?? 0) * (int) ($item['quantity'] ?? 1));

            $session->update([
                'cart_items_json' => array_values($cart),
                'cart_subtotal' => $subtotal,
            ]);

            AnalyticsEvent::create([
                'session_id' => $session->session_id,
                'event_type' => 'add_to_cart',
                'product_id' => $product->id,
                'category_id' => $product->category_id,
                'page_path' => $request->headers->get('referer') ? Str::limit((string) parse_url((string) $request->headers->get('referer'), PHP_URL_PATH), 500, '') : '/cart/add',
                'traffic_source' => $session->traffic_source,
                'meta_json' => [
                    'title' => $product->title,
                    'quantity' => $quantity,
                    'variant' => $variant,
                    'price' => (float) $product->price,
                ],
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
        }
    }

    /**
     * Update session cart snapshot after cart quantity/remove changes.
     *
     * @param  array<string, array<string, mixed>>  $cart
     */
    public function syncCartSnapshot(Request $request, array $cart): void
    {
        $session = $this->touchSession($request);
        if (! $session) {
            return;
        }

        try {
            $subtotal = (float) collect($cart)->sum(fn (array $item): float => (float) ($item['price'] ?? 0) * (int) ($item['quantity'] ?? 1));
            $session->update([
                'cart_items_json' => array_values($cart),
                'cart_subtotal' => $subtotal,
            ]);
        } catch (\Throwable) {
        }
    }

    /**
     * Record checkout start (visiting /checkout with items or opening 1-Click Quick COD modal).
     *
     * @param  array<int|string, array<string, mixed>>  $cart
     */
    public function recordCheckoutStart(Request $request, array $cart, float $subtotal, ?Product $quickProduct = null): void
    {
        $session = $this->touchSession($request, 'checkout');
        if (! $session) {
            return;
        }

        try {
            $itemsSnapshot = array_values($cart);
            if (empty($itemsSnapshot) && $quickProduct) {
                $itemsSnapshot = [[
                    'product_id' => $quickProduct->id,
                    'title' => $quickProduct->title,
                    'slug' => $quickProduct->slug,
                    'price' => (float) $quickProduct->price,
                    'quantity' => 1,
                    'variant' => 'Quick Order COD',
                ]];
                $subtotal = (float) $quickProduct->price;
            }

            $session->update([
                'cart_items_json' => $itemsSnapshot,
                'cart_subtotal' => $subtotal,
                'reached_checkout_at' => now(),
                'highest_stage' => 'checkout',
            ]);

            AnalyticsEvent::create([
                'session_id' => $session->session_id,
                'event_type' => 'checkout_start',
                'product_id' => $quickProduct?->id,
                'page_path' => $quickProduct ? '/quick-checkout-modal' : '/checkout',
                'traffic_source' => $session->traffic_source,
                'meta_json' => [
                    'subtotal' => $subtotal,
                    'item_count' => count($itemsSnapshot),
                    'mode' => $quickProduct ? 'quick_cod_modal' : 'checkout_page',
                ],
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
        }
    }

    /**
     * Attach a customer's captured mobile number to the analytics session without altering funnel stage.
     */
    public function captureCustomerPhone(Request $request, string $phone): void
    {
        $cleanPhone = Str::limit(trim($phone), 30, '');
        if ($cleanPhone === '') {
            return;
        }

        $session = $this->touchSession($request);
        if (! $session) {
            return;
        }

        try {
            $session->update([
                'customer_phone' => $cleanPhone,
            ]);
        } catch (\Throwable) {
        }
    }

    /**
     * Save partial checkout / Quick COD customer details so admin can follow up on abandoned checkouts.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveCheckoutDraft(Request $request, array $data): void
    {
        $session = $this->touchSession($request, 'checkout');
        if (! $session) {
            return;
        }

        try {
            $updates = [
                'reached_checkout_at' => now(),
                'highest_stage' => 'checkout',
            ];

            if (! empty($data['customer_name'])) {
                $updates['customer_name'] = Str::limit(trim((string) $data['customer_name']), 120, '');
            }
            if (! empty($data['customer_phone'])) {
                $updates['customer_phone'] = Str::limit(trim((string) $data['customer_phone']), 30, '');
            }
            if (! empty($data['customer_email'])) {
                $updates['customer_email'] = Str::limit(trim((string) $data['customer_email']), 150, '');
            }
            if (! empty($data['delivery_address'])) {
                $updates['delivery_address'] = Str::limit(trim((string) $data['delivery_address']), 500, '');
            }

            $cart = session()->get('cart', []);
            if (! empty($cart)) {
                $updates['cart_items_json'] = array_values($cart);
                $updates['cart_subtotal'] = (float) collect($cart)->sum(fn (array $item): float => (float) ($item['price'] ?? 0) * (int) ($item['quantity'] ?? 1));
            } elseif (! empty($data['product_id'])) {
                $product = Product::find((int) $data['product_id']);
                if ($product) {
                    $qty = max(1, (int) ($data['quantity'] ?? 1));
                    $updates['cart_items_json'] = [[
                        'product_id' => $product->id,
                        'title' => $product->title,
                        'slug' => $product->slug,
                        'price' => (float) $product->price,
                        'quantity' => $qty,
                        'variant' => (string) ($data['variant'] ?? 'Quick Order COD'),
                    ]];
                    $updates['cart_subtotal'] = (float) $product->price * $qty;
                }
            }

            $session->update($updates);
        } catch (\Throwable) {
        }
    }

    /**
     * Record a completed purchase and mark the session as converted.
     */
    public function recordPurchase(Request $request, Order $order): void
    {
        $session = $this->touchSession($request, 'purchased');
        if (! $session) {
            return;
        }

        try {
            $session->update([
                'purchased_at' => now(),
                'last_order_number' => $order->order_number,
                'highest_stage' => 'purchased',
            ]);

            AnalyticsEvent::create([
                'session_id' => $session->session_id,
                'event_type' => 'purchase',
                'page_path' => '/order-success/'.$order->order_number,
                'traffic_source' => $session->traffic_source,
                'meta_json' => [
                    'order_number' => $order->order_number,
                    'total' => (float) $order->total,
                ],
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
        }
    }

    /**
     * Build full analytics, SEO traffic, conversion funnel, and abandoned checkout report.
     *
     * @return array<string, mixed>
     */
    public function getReport(?int $days = 30): array
    {
        $since = $days !== null ? Carbon::now()->subDays($days) : null;
        if ($days === 0) {
            $since = Carbon::today();
        }

        $sessionQuery = AnalyticsSession::query();
        if ($since) {
            $sessionQuery->where('last_activity_at', '>=', $since);
        }

        $rawSessions = (clone $sessionQuery)->get();
        [$sessions, $excludedSessionIds] = $this->filterCleanSessions($rawSessions);
        $filteredNoiseCount = count($excludedSessionIds);

        $totalVisitors = $sessions->count();
        $productViewers = $sessions->filter(fn (AnalyticsSession $s): bool => (self::STAGE_ORDER[$s->highest_stage] ?? 1) >= 2)->count();
        $cartAdders = $sessions->filter(fn (AnalyticsSession $s): bool => (self::STAGE_ORDER[$s->highest_stage] ?? 1) >= 3)->count();
        $checkoutVisitors = $sessions->filter(fn (AnalyticsSession $s): bool => $s->reached_checkout_at !== null || (self::STAGE_ORDER[$s->highest_stage] ?? 1) >= 4)->count();
        $purchasers = $sessions->filter(fn (AnalyticsSession $s): bool => $s->purchased_at !== null)->count();

        $abandonedCheckoutSessions = $sessions
            ->filter(function (AnalyticsSession $s): bool {
                if ($s->reached_checkout_at === null) {
                    return false;
                }

                return $s->purchased_at === null || $s->reached_checkout_at->gt($s->purchased_at);
            })
            ->sortByDesc('reached_checkout_at')
            ->values();

        $abandonedCartSessions = $sessions
            ->filter(function (AnalyticsSession $s): bool {
                if ($s->purchased_at !== null) {
                    return false;
                }
                if ($s->reached_checkout_at !== null) {
                    return false;
                }

                return $s->highest_stage === 'add_to_cart' && ! empty($s->cart_items_json);
            })
            ->sortByDesc('last_activity_at')
            ->values();

        $googleVisitors = $sessions->where('traffic_source', 'Google Search')->count();
        $facebookVisitors = $sessions->where('traffic_source', 'Facebook')->count();

        // Traffic sources breakdown
        $trafficSources = $sessions
            ->groupBy('traffic_source')
            ->map(function ($group, $source): array {
                $visits = $group->count();
                $checkouts = $group->filter(fn (AnalyticsSession $s): bool => $s->reached_checkout_at !== null)->count();
                $orders = $group->filter(fn (AnalyticsSession $s): bool => $s->purchased_at !== null)->count();

                return [
                    'source' => $source,
                    'visits' => $visits,
                    'checkouts' => $checkouts,
                    'orders' => $orders,
                    'conversion_rate' => $visits > 0 ? round(($orders / $visits) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('visits')
            ->values()
            ->all();

        // Events queries
        $eventBase = AnalyticsEvent::query();
        if ($since) {
            $eventBase->where('created_at', '>=', $since);
        }
        if (! empty($excludedSessionIds)) {
            foreach (array_chunk($excludedSessionIds, 400) as $chunk) {
                $eventBase->whereNotIn('session_id', $chunk);
            }
        }

        $totalPageViews = (clone $eventBase)->where('event_type', 'page_view')->count();

        $topViewedProducts = (clone $eventBase)
            ->where('event_type', 'product_view')
            ->whereNotNull('product_id')
            ->select('product_id', DB::raw('COUNT(*) as views_count'), DB::raw('COUNT(DISTINCT session_id) as unique_viewers'))
            ->groupBy('product_id')
            ->orderByDesc('views_count')
            ->with('product.category')
            ->take(10)
            ->get();

        $topCartProducts = (clone $eventBase)
            ->where('event_type', 'add_to_cart')
            ->whereNotNull('product_id')
            ->select('product_id', DB::raw('COUNT(*) as cart_adds'))
            ->groupBy('product_id')
            ->orderByDesc('cart_adds')
            ->with('product.category')
            ->take(10)
            ->get();

        $topSearches = (clone $eventBase)
            ->where('event_type', 'search')
            ->whereNotNull('search_query')
            ->select('search_query', DB::raw('COUNT(*) as search_count'))
            ->groupBy('search_query')
            ->orderByDesc('search_count')
            ->take(10)
            ->get();

        $deviceBreakdown = $sessions
            ->groupBy('device_type')
            ->map(fn ($group, $device): array => [
                'device' => ucfirst((string) $device),
                'count' => $group->count(),
            ])
            ->sortByDesc('count')
            ->values()
            ->all();

        // SEO readiness status
        $seoSettings = app(SeoService::class)->getSettings();
        $activeProducts = Product::where('is_active', true)->count();
        $productsWithSeo = Product::where('is_active', true)
            ->whereNotNull('meta_title')
            ->where('meta_title', '!=', '')
            ->whereNotNull('meta_description')
            ->where('meta_description', '!=', '')
            ->count();
        $totalCategories = Category::count();
        $categoriesWithSeo = Category::whereNotNull('meta_title')
            ->where('meta_title', '!=', '')
            ->count();

        $chartDays = ($days !== null && $days > 0) ? min($days, 30) : ($days === 0 ? 7 : 14);
        $dailySeries = $this->buildDailySeries($chartDays);

        return [
            'funnel' => [
                'visitors' => $totalVisitors,
                'page_views' => $totalPageViews,
                'product_views' => $productViewers,
                'add_to_cart' => $cartAdders,
                'checkout_reached' => $checkoutVisitors,
                'purchased' => $purchasers,
                'abandoned_checkouts' => $abandonedCheckoutSessions->count(),
                'abandoned_carts' => $abandonedCartSessions->count(),
                'abandoned_checkout_value' => (float) $abandonedCheckoutSessions->sum('cart_subtotal'),
                'checkout_drop_rate' => $checkoutVisitors > 0
                    ? round(($abandonedCheckoutSessions->count() / $checkoutVisitors) * 100, 1)
                    : 0.0,
                'overall_conversion_rate' => $totalVisitors > 0
                    ? round(($purchasers / $totalVisitors) * 100, 1)
                    : 0.0,
            ],
            'google_visitors' => $googleVisitors,
            'facebook_visitors' => $facebookVisitors,
            'traffic_sources' => $trafficSources,
            'device_breakdown' => $deviceBreakdown,
            'top_viewed_products' => $topViewedProducts,
            'top_cart_products' => $topCartProducts,
            'top_searches' => $topSearches,
            'abandoned_checkout_sessions' => $abandonedCheckoutSessions->take(20),
            'abandoned_cart_sessions' => $abandonedCartSessions->take(20),
            'daily_series' => $dailySeries,
            'filtered_noise_count' => $filteredNoiseCount,
            'seo_status' => [
                'active_products' => $activeProducts,
                'products_with_seo' => $productsWithSeo,
                'total_categories' => $totalCategories,
                'categories_with_seo' => $categoriesWithSeo,
                'google_verified' => ! empty($seoSettings['seo_google_verification']),
                'ga4_configured' => ! empty($seoSettings['seo_ga4_id']),
                'pixel_configured' => ! empty($seoSettings['seo_fb_pixel_id']),
                'schema_enabled' => $seoSettings['seo_schema_enabled'] === '1',
                'sitemap_url' => route('seo.sitemap'),
            ],
        ];
    }

    /**
     * Filter out bot/crawler sessions and collapse duplicate cookie-less sessions from the same IP+UA within 60-minute windows.
     *
     * @param  Collection<int, AnalyticsSession>  $rawSessions
     * @return array{0: Collection<int, AnalyticsSession>, 1: array<int, string>}
     */
    protected function filterCleanSessions(Collection $rawSessions): array
    {
        $excludedIds = [];
        $humanSessions = collect();

        foreach ($rawSessions as $session) {
            if ($this->isBot($session->user_agent)) {
                $excludedIds[] = $session->session_id;

                continue;
            }
            $humanSessions->push($session);
        }

        // Prioritize sessions with higher funnel progress / customer contact details so deduplication always keeps the richest session
        $sorted = $humanSessions->sortByDesc(function (AnalyticsSession $s): array {
            return [
                $s->purchased_at !== null ? 1 : 0,
                $s->reached_checkout_at !== null ? 1 : 0,
                self::STAGE_ORDER[$s->highest_stage] ?? 1,
                ! empty($s->customer_phone) ? 1 : 0,
                ($s->last_activity_at ?? $s->created_at)?->timestamp ?? 0,
            ];
        })->values();

        $seenFingerprints = [];
        $clean = collect();

        foreach ($sorted as $session) {
            // Never collapse completed purchases or checkout sessions
            if ($session->purchased_at !== null || $session->reached_checkout_at !== null) {
                $clean->push($session);

                continue;
            }

            $ip = trim((string) $session->ip_address);
            $ua = trim((string) $session->user_agent);

            if ($ip !== '' && $ua !== '') {
                $ts = ($session->last_activity_at ?? $session->created_at)?->timestamp ?? 0;
                $hourBucket = intdiv($ts, 3600);
                $fingerprint = md5($ip.'|'.$ua.'|'.$hourBucket);

                if (isset($seenFingerprints[$fingerprint])) {
                    $excludedIds[] = $session->session_id;

                    continue;
                }

                $seenFingerprints[$fingerprint] = true;
            }

            $clean->push($session);
        }

        return [$clean, array_values(array_unique($excludedIds))];
    }

    /**
     * Permanently purge historical bot and duplicate cookie-less sessions (and their events) from the database.
     *
     * @return array{bots_removed: int, duplicates_removed: int, total_removed: int}
     */
    public function purgeBotAndDuplicateSessions(): array
    {
        $allSessions = AnalyticsSession::orderByDesc('last_activity_at')->get();
        $botSessionIds = [];
        $humanSessions = collect();

        foreach ($allSessions as $session) {
            if ($this->isBot($session->user_agent)) {
                $botSessionIds[] = $session->session_id;

                continue;
            }
            $humanSessions->push($session);
        }

        [, $duplicateIds] = $this->filterCleanSessions($humanSessions);

        $allToRemove = array_values(array_unique(array_merge($botSessionIds, $duplicateIds)));

        foreach (array_chunk($allToRemove, 300) as $chunk) {
            AnalyticsEvent::whereIn('session_id', $chunk)->delete();
            AnalyticsSession::whereIn('session_id', $chunk)->delete();
        }

        return [
            'bots_removed' => count($botSessionIds),
            'duplicates_removed' => count($duplicateIds),
            'total_removed' => count($allToRemove),
        ];
    }

    /**
     * Build day-by-day series for interactive dashboard charts (visitors, Google traffic, orders, revenue, abandoned checkouts).
     *
     * @return array{labels: array<int, string>, visitors: array<int, int>, google_visitors: array<int, int>, orders: array<int, int>, revenue: array<int, float>, abandoned: array<int, int>}
     */
    protected function buildDailySeries(int $chartDays): array
    {
        $startDate = Carbon::today()->subDays(max(1, $chartDays) - 1);

        $rawSessions = AnalyticsSession::where('last_activity_at', '>=', $startDate)->get();
        [$sessions] = $this->filterCleanSessions($rawSessions);
        $orders = Order::where('created_at', '>=', $startDate)
            ->where('order_status', '!=', 'cancelled')
            ->get();

        $sessionsByDay = $sessions->groupBy(fn (AnalyticsSession $s): string => ($s->last_activity_at ?? $s->created_at)->format('Y-m-d'));
        $ordersByDay = $orders->groupBy(fn (Order $o): string => $o->created_at->format('Y-m-d'));

        $labels = [];
        $visitorsSeries = [];
        $googleSeries = [];
        $ordersSeries = [];
        $revenueSeries = [];
        $abandonedSeries = [];

        for ($i = 0; $i < $chartDays; $i++) {
            $day = $startDate->copy()->addDays($i);
            $key = $day->format('Y-m-d');
            $daySessions = $sessionsByDay->get($key, collect());
            $dayOrders = $ordersByDay->get($key, collect());

            $labels[] = $day->format('M d');
            $visitorsSeries[] = $daySessions->count();
            $googleSeries[] = $daySessions->where('traffic_source', 'Google Search')->count();
            $ordersSeries[] = $dayOrders->count();
            $revenueSeries[] = round((float) $dayOrders->sum('total'), 0);
            $abandonedSeries[] = $daySessions->filter(function (AnalyticsSession $s): bool {
                if ($s->reached_checkout_at === null) {
                    return false;
                }

                return $s->purchased_at === null || $s->reached_checkout_at->gt($s->purchased_at);
            })->count();
        }

        return [
            'labels' => $labels,
            'visitors' => $visitorsSeries,
            'google_visitors' => $googleSeries,
            'orders' => $ordersSeries,
            'revenue' => $revenueSeries,
            'abandoned' => $abandonedSeries,
        ];
    }
}
