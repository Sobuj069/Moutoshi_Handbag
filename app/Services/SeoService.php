<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SeoService
{
    public const CACHE_SETTINGS_KEY = 'seo_settings_cache_v1';

    public const CACHE_SITEMAP_KEY = 'seo_sitemap_xml_v1';

    /**
     * Retrieve all SEO and storefront settings merged with optimized defaults.
     *
     * @return array<string, string>
     */
    public function getSettings(): array
    {
        return Cache::remember(self::CACHE_SETTINGS_KEY, 3600, function (): array {
            try {
                $stored = Setting::pluck('value', 'key')->toArray();
            } catch (\Throwable) {
                $stored = [];
            }

            $defaults = [
                'site_name' => 'Moutoshi Handbag',
                'site_tagline' => 'Handbag Haven | Premium Tote Bags & Ladies Handbags in Bangladesh',
                'phone' => '+880 1711-000000',
                'email' => 'support@moutoshihandbag.shop',
                'address' => 'Dhaka, Bangladesh',
                'facebook_url' => 'https://www.facebook.com/profile.php?id=61559952171891',
                'instagram_url' => 'https://instagram.com/moutoshihandbag',
                'logo' => 'assets/images/logo.png',
                'delivery_inside_dhaka' => '80',
                'delivery_outside_dhaka' => '130',
                // Dynamic SEO Settings
                'seo_home_title' => 'Moutoshi Handbag | Buy Tote Bags, Canvas Bags & Ladies Handbags in Bangladesh',
                'seo_home_description' => 'Shop aesthetic canvas tote bags, embroidered tote bags, shoulder bags, crossbody bags, and stylish ladies handbags in Bangladesh at Moutoshi Handbag. Cash on Delivery & fast nationwide shipping.',
                'seo_home_keywords' => 'tote bag, tote bag bangladesh, canvas tote bag, ladies handbag bd, embroidered tote bag, shoulder bag, crossbody bag, college bag, university bag, moutoshi handbag, bag shop dhaka',
                'seo_title_suffix' => 'Moutoshi Handbag BD',
                'seo_default_og_image' => 'assets/images/bags/moutoshi-bag-02.jpg',
                'seo_home_intro_heading' => 'Handcrafted Tote Bags & Ladies Handbags in Bangladesh',
                'seo_home_intro_text' => 'Moutoshi Handbag (Handbag Haven) is Bangladesh\'s trusted online destination for aesthetic canvas tote bags, hand-embroidered tote bags, spacious university & office bags, shoulder bags, crossbody bags, and everyday ladies handbags. Every bag is crafted with durable washable fabric, reinforced stitching, and practical compartments — delivered to your doorstep across Dhaka and all 64 districts with Cash on Delivery and 7-day hassle-free exchange.',
                'seo_organization_name' => 'Moutoshi Handbag',
                'seo_city' => 'Dhaka',
                'seo_country' => 'BD',
                'seo_price_range' => '৳500 - ৳3000',
                'seo_schema_enabled' => '1',
                'seo_google_verification' => '',
                'seo_bing_verification' => '',
                'seo_facebook_domain_verification' => '',
                'seo_ga4_id' => '',
                'seo_gtm_id' => '',
                'seo_fb_pixel_id' => '',
                'seo_robots_txt' => $this->defaultRobotsTxt(),
            ];

            $merged = [];
            foreach ($defaults as $key => $fallback) {
                $val = $stored[$key] ?? null;
                $merged[$key] = ($val !== null && $val !== '') ? (string) $val : (string) $fallback;
            }

            return $merged;
        });
    }

    /**
     * Clear cached SEO settings and sitemap XML.
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_SETTINGS_KEY);
        Cache::forget(self::CACHE_SITEMAP_KEY);
    }

    /**
     * Default robots.txt rules with dynamic sitemap URL.
     */
    public function defaultRobotsTxt(): string
    {
        $sitemapUrl = rtrim(url('/'), '/').'/sitemap.xml';

        return implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /admin/*',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /customer',
            'Disallow: /customer/*',
            'Disallow: /order-success',
            'Disallow: /order-success/*',
            'Disallow: /webhooks/*',
            'Disallow: /search?*',
            '',
            'Sitemap: '.$sitemapUrl,
        ]);
    }

    /**
     * Resolve an asset/storage path or URL to an absolute HTTPS/HTTP URL.
     */
    public function absoluteAssetUrl(?string $path, ?string $fallback = null): string
    {
        $candidate = trim((string) ($path ?: $fallback ?: 'assets/images/logo.png'));

        if (str_starts_with($candidate, 'http://') || str_starts_with($candidate, 'https://')) {
            return $candidate;
        }

        if (str_starts_with($candidate, 'assets/') || str_starts_with($candidate, 'images/') || str_starts_with($candidate, 'uploads/') || str_starts_with($candidate, 'storage/')) {
            return asset($candidate);
        }

        return asset('storage/'.ltrim($candidate, '/'));
    }

    /**
     * Build global Organization/Store and WebSite SearchAction JSON-LD schemas.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buildGlobalSchemas(): array
    {
        $settings = $this->getSettings();
        if ($settings['seo_schema_enabled'] !== '1') {
            return [];
        }

        $baseUrl = rtrim(url('/'), '/');
        $logoUrl = $this->absoluteAssetUrl($settings['logo'], 'assets/images/logo.png');
        $sameAs = array_values(array_filter([
            $settings['facebook_url'] !== '#' ? $settings['facebook_url'] : null,
            $settings['instagram_url'] !== '#' ? $settings['instagram_url'] : null,
        ]));

        $organization = [
            '@context' => 'https://schema.org',
            '@type' => 'Store',
            '@id' => $baseUrl.'/#store',
            'name' => $settings['seo_organization_name'],
            'url' => $baseUrl,
            'logo' => $logoUrl,
            'image' => $this->absoluteAssetUrl($settings['seo_default_og_image']),
            'description' => $settings['seo_home_description'],
            'telephone' => $settings['phone'],
            'email' => $settings['email'],
            'priceRange' => $settings['seo_price_range'],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $settings['address'],
                'addressLocality' => $settings['seo_city'],
                'addressCountry' => $settings['seo_country'],
            ],
            'areaServed' => [
                '@type' => 'Country',
                'name' => 'Bangladesh',
            ],
            'sameAs' => $sameAs,
        ];

        $website = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => $baseUrl.'/#website',
            'name' => $settings['seo_organization_name'],
            'url' => $baseUrl,
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => $baseUrl.'/search?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];

        return [$organization, $website];
    }

    /**
     * Build SEO metadata and structured data for the homepage.
     *
     * @param  iterable<int, Product>  $featuredProducts
     * @param  iterable<int, Category>  $categories
     * @return array<string, mixed>
     */
    public function forHome(iterable $featuredProducts = [], iterable $categories = []): array
    {
        $settings = $this->getSettings();
        $schemas = $this->buildGlobalSchemas();

        if ($settings['seo_schema_enabled'] === '1') {
            $itemListElements = [];
            $position = 1;
            foreach ($featuredProducts as $product) {
                $itemListElements[] = [
                    '@type' => 'ListItem',
                    'position' => $position++,
                    'url' => route('product.show', $product->slug),
                    'name' => $product->title,
                ];
            }

            if (! empty($itemListElements)) {
                $schemas[] = [
                    '@context' => 'https://schema.org',
                    '@type' => 'ItemList',
                    'name' => 'Featured Tote Bags & Handbags in Bangladesh',
                    'itemListElement' => $itemListElements,
                ];
            }
        }

        return [
            'title' => $settings['seo_home_title'],
            'description' => $settings['seo_home_description'],
            'keywords' => $settings['seo_home_keywords'],
            'canonical' => route('home'),
            'robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
            'og_type' => 'website',
            'og_image' => $this->absoluteAssetUrl($settings['seo_default_og_image']),
            'og_image_alt' => $settings['seo_organization_name'].' — Tote Bags & Ladies Handbags Bangladesh',
            'schemas' => $schemas,
        ];
    }

    /**
     * Build SEO metadata and structured data for collection/category/search pages.
     *
     * @param  iterable<int, Product>  $products
     * @return array<string, mixed>
     */
    public function forCollection(?Category $category, ?string $searchQuery, string $sort, int $page, iterable $products): array
    {
        $settings = $this->getSettings();
        $suffix = $settings['seo_title_suffix'];

        if ($searchQuery) {
            $title = "Search results for \"{$searchQuery}\" | {$suffix}";
            $description = "Search results for {$searchQuery} at {$settings['site_name']}. Explore tote bags, canvas bags, and ladies handbags with Cash on Delivery in Bangladesh.";
            $keywords = "{$searchQuery}, tote bag, ladies bag, {$settings['seo_home_keywords']}";
            $canonical = route('shop.index', $category?->slug ?? 'all');
            $robots = 'noindex, follow';
        } elseif ($category) {
            $generated = $this->generateCategorySeoDefaults($category);
            $title = $category->meta_title ?: $generated['meta_title'];
            $description = $category->meta_description ?: $generated['meta_description'];
            $keywords = $category->meta_keywords ?: $generated['meta_keywords'];
            $canonical = route('shop.index', $category->slug);
            $robots = ($sort !== 'featured' || $page > 1)
                ? 'noindex, follow'
                : 'index, follow, max-image-preview:large';
        } else {
            $title = "All Tote Bags, Handbags & Collections | {$suffix}";
            $description = 'Browse our complete collection of canvas tote bags, embroidered totes, shoulder bags, crossbody bags, and ladies handbags in Bangladesh. Order online with Cash on Delivery.';
            $keywords = $settings['seo_home_keywords'];
            $canonical = route('shop.index', 'all');
            $robots = ($sort !== 'featured' || $page > 1)
                ? 'noindex, follow'
                : 'index, follow, max-image-preview:large';
        }

        $schemas = $this->buildGlobalSchemas();

        if ($settings['seo_schema_enabled'] === '1' && ! $searchQuery) {
            $breadcrumbs = [
                ['name' => 'Home', 'url' => route('home')],
            ];
            if ($category) {
                $breadcrumbs[] = ['name' => 'Collections', 'url' => route('shop.index', 'all')];
                $breadcrumbs[] = ['name' => $category->name, 'url' => route('shop.index', $category->slug)];
            } else {
                $breadcrumbs[] = ['name' => 'All Collections', 'url' => route('shop.index', 'all')];
            }

            $schemas[] = $this->buildBreadcrumbSchema($breadcrumbs);

            $items = [];
            $pos = 1;
            foreach ($products as $product) {
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => $pos++,
                    'url' => route('product.show', $product->slug),
                    'name' => $product->title,
                ];
            }

            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => $category ? $category->name : 'All Bag Collections',
                'description' => $description,
                'url' => $canonical,
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'itemListElement' => $items,
                ],
            ];
        }

        $ogImage = $category && $category->image
            ? $category->image_url
            : $this->absoluteAssetUrl($settings['seo_default_og_image']);

        return [
            'title' => $title,
            'description' => Str::limit(trim(strip_tags($description)), 160),
            'keywords' => $keywords,
            'canonical' => $canonical,
            'robots' => $robots,
            'og_type' => 'website',
            'og_image' => $ogImage,
            'og_image_alt' => $category ? "{$category->name} — {$settings['site_name']}" : "All Bag Collections — {$settings['site_name']}",
            'schemas' => $schemas,
        ];
    }

    /**
     * Build SEO metadata, OpenGraph product tags, and Product JSON-LD for a product page.
     *
     * @return array<string, mixed>
     */
    public function forProduct(Product $product): array
    {
        $settings = $this->getSettings();
        $generated = $this->generateProductSeoDefaults($product);

        $title = $product->meta_title ?: $generated['meta_title'];
        $description = Str::limit(trim(strip_tags((string) ($product->meta_description ?: $generated['meta_description']))), 160);
        $keywords = $product->meta_keywords ?: $generated['meta_keywords'];
        $canonical = route('product.show', $product->slug);

        $imageUrls = [];
        if ($product->primary_image_url) {
            $imageUrls[] = $product->primary_image_url;
        }
        foreach ($product->images as $img) {
            if ($img->url && ! in_array($img->url, $imageUrls, true)) {
                $imageUrls[] = $img->url;
            }
        }
        if (empty($imageUrls)) {
            $imageUrls[] = $this->absoluteAssetUrl($settings['seo_default_og_image']);
        }

        $schemas = $this->buildGlobalSchemas();

        if ($settings['seo_schema_enabled'] === '1') {
            $breadcrumbs = [
                ['name' => 'Home', 'url' => route('home')],
            ];
            if ($product->category) {
                $breadcrumbs[] = [
                    'name' => $product->category->name,
                    'url' => route('shop.index', $product->category->slug),
                ];
            }
            $breadcrumbs[] = ['name' => $product->title, 'url' => $canonical];

            $schemas[] = $this->buildBreadcrumbSchema($breadcrumbs);

            $cleanDesc = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($product->description ?: $product->short_description ?: $description))));

            $productSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $product->title,
                'image' => $imageUrls,
                'description' => Str::limit($cleanDesc, 500),
                'sku' => $product->sku ?: ('MH-'.$product->id),
                'mpn' => $product->sku ?: ('MH-'.$product->id),
                'brand' => [
                    '@type' => 'Brand',
                    'name' => $settings['seo_organization_name'],
                ],
                'offers' => [
                    '@type' => 'Offer',
                    'url' => $canonical,
                    'priceCurrency' => 'BDT',
                    'price' => number_format((float) $product->price, 2, '.', ''),
                    'priceValidUntil' => now()->addMonths(6)->format('Y-m-d'),
                    'itemCondition' => 'https://schema.org/NewCondition',
                    'availability' => $product->stock > 0
                        ? 'https://schema.org/InStock'
                        : 'https://schema.org/OutOfStock',
                    'seller' => [
                        '@type' => 'Organization',
                        'name' => $settings['seo_organization_name'],
                    ],
                    'shippingDetails' => [
                        '@type' => 'OfferShippingDetails',
                        'shippingRate' => [
                            '@type' => 'MonetaryAmount',
                            'value' => (string) $settings['delivery_inside_dhaka'],
                            'currency' => 'BDT',
                        ],
                        'shippingDestination' => [
                            '@type' => 'DefinedRegion',
                            'addressCountry' => 'BD',
                        ],
                    ],
                    'hasMerchantReturnPolicy' => [
                        '@type' => 'MerchantReturnPolicy',
                        'applicableCountry' => 'BD',
                        'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                        'merchantReturnDays' => 7,
                        'returnMethod' => 'https://schema.org/ReturnByMail',
                    ],
                ],
            ];

            if ($product->category) {
                $productSchema['category'] = $product->category->name;
            }

            $approvedReviews = $product->relationLoaded('approvedReviews')
                ? $product->approvedReviews
                : $product->approvedReviews()->get();

            if ($approvedReviews->count() > 0) {
                $productSchema['aggregateRating'] = [
                    '@type' => 'AggregateRating',
                    'ratingValue' => number_format((float) $approvedReviews->avg('rating'), 1, '.', ''),
                    'reviewCount' => $approvedReviews->count(),
                    'bestRating' => '5',
                    'worstRating' => '1',
                ];

                $productSchema['review'] = $approvedReviews->take(5)->map(fn ($rev): array => [
                    '@type' => 'Review',
                    'author' => [
                        '@type' => 'Person',
                        'name' => $rev->reviewer_name,
                    ],
                    'datePublished' => ($rev->approved_at ?? $rev->created_at)->format('Y-m-d'),
                    'reviewBody' => $rev->comment,
                    'reviewRating' => [
                        '@type' => 'Rating',
                        'ratingValue' => (string) $rev->rating,
                        'bestRating' => '5',
                        'worstRating' => '1',
                    ],
                ])->values()->all();
            }

            $schemas[] = $productSchema;
        }

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'canonical' => $canonical,
            'robots' => 'index, follow, max-image-preview:large',
            'og_type' => 'product',
            'og_image' => $imageUrls[0],
            'og_image_alt' => $product->title.' — '.($product->category?->name ?? 'Handbag').' | '.$settings['site_name'],
            'product_og' => [
                'price_amount' => number_format((float) $product->price, 2, '.', ''),
                'price_currency' => 'BDT',
                'availability' => $product->stock > 0 ? 'in stock' : 'out of stock',
                'brand' => $settings['seo_organization_name'],
            ],
            'schemas' => $schemas,
        ];
    }

    /**
     * Build SEO metadata and BlogPosting JSON-LD for a blog article.
     *
     * @param  array<string, mixed>  $article
     * @return array<string, mixed>
     */
    public function forArticle(array $article): array
    {
        $settings = $this->getSettings();
        $canonical = route('blog.show', $article['slug']);
        $imageUrl = $this->absoluteAssetUrl($article['image'] ?? null, $settings['seo_default_og_image']);

        $schemas = $this->buildGlobalSchemas();

        if ($settings['seo_schema_enabled'] === '1') {
            $schemas[] = $this->buildBreadcrumbSchema([
                ['name' => 'Home', 'url' => route('home')],
                ['name' => 'Journal', 'url' => route('blog.index')],
                ['name' => $article['title'], 'url' => $canonical],
            ]);

            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'BlogPosting',
                'headline' => $article['title'],
                'description' => $article['excerpt'],
                'image' => $imageUrl,
                'mainEntityOfPage' => $canonical,
                'datePublished' => date('c', strtotime((string) ($article['date'] ?? 'now'))),
                'author' => [
                    '@type' => 'Organization',
                    'name' => $settings['seo_organization_name'],
                ],
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => $settings['seo_organization_name'],
                    'logo' => [
                        '@type' => 'ImageObject',
                        'url' => $this->absoluteAssetUrl($settings['logo']),
                    ],
                ],
            ];
        }

        return [
            'title' => $article['title'].' | '.$settings['seo_title_suffix'],
            'description' => Str::limit(trim(strip_tags((string) $article['excerpt'])), 160),
            'keywords' => $article['keywords'] ?? ($article['category'].', tote bag style guide, handbag care bangladesh, '.$settings['seo_home_keywords']),
            'canonical' => $canonical,
            'robots' => 'index, follow, max-image-preview:large',
            'og_type' => 'article',
            'og_image' => $imageUrl,
            'og_image_alt' => $article['title'],
            'schemas' => $schemas,
        ];
    }

    /**
     * Build SEO metadata and FAQPage JSON-LD for the FAQs page.
     *
     * @param  array<int, array{question: string, answer: string}>  $faqItems
     * @return array<string, mixed>
     */
    public function forFaqs(array $faqItems): array
    {
        $settings = $this->getSettings();
        $canonical = route('page.faqs');
        $schemas = $this->buildGlobalSchemas();

        if ($settings['seo_schema_enabled'] === '1') {
            $schemas[] = $this->buildBreadcrumbSchema([
                ['name' => 'Home', 'url' => route('home')],
                ['name' => 'FAQs', 'url' => $canonical],
            ]);

            $mainEntity = [];
            foreach ($faqItems as $item) {
                $mainEntity[] = [
                    '@type' => 'Question',
                    'name' => $item['question'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $item['answer'],
                    ],
                ];
            }

            if (! empty($mainEntity)) {
                $schemas[] = [
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => $mainEntity,
                ];
            }
        }

        return [
            'title' => 'Frequently Asked Questions | '.$settings['seo_title_suffix'],
            'description' => 'Find answers about ordering tote bags and handbags, Cash on Delivery, shipping charges in Dhaka & Bangladesh, order tracking, and 7-day easy exchanges.',
            'keywords' => 'moutoshi handbag faq, tote bag delivery bangladesh, cash on delivery handbag bd, return policy',
            'canonical' => $canonical,
            'robots' => 'index, follow',
            'og_type' => 'website',
            'og_image' => $this->absoluteAssetUrl($settings['seo_default_og_image']),
            'og_image_alt' => 'Frequently Asked Questions — '.$settings['site_name'],
            'schemas' => $schemas,
        ];
    }

    /**
     * Build SEO metadata and structured data for standard static or utility pages.
     *
     * @return array<string, mixed>
     */
    public function forPage(
        string $title,
        string $description,
        ?string $keywords = null,
        string $robots = 'index, follow',
        string $schemaType = 'WebPage',
        ?string $canonical = null
    ): array {
        $settings = $this->getSettings();
        $resolvedCanonical = $canonical ?: url()->current();
        $schemas = str_starts_with($robots, 'noindex') ? [] : $this->buildGlobalSchemas();

        if (! str_starts_with($robots, 'noindex') && $settings['seo_schema_enabled'] === '1') {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => $schemaType,
                'name' => $title,
                'description' => $description,
                'url' => $resolvedCanonical,
            ];
        }

        return [
            'title' => $title,
            'description' => Str::limit(trim(strip_tags($description)), 160),
            'keywords' => $keywords ?: $settings['seo_home_keywords'],
            'canonical' => $resolvedCanonical,
            'robots' => $robots,
            'og_type' => 'website',
            'og_image' => $this->absoluteAssetUrl($settings['seo_default_og_image']),
            'og_image_alt' => $title,
            'schemas' => $schemas,
        ];
    }

    /**
     * Generate smart, Bangladesh-targeted SEO defaults for a Product.
     *
     * @return array{meta_title: string, meta_description: string, meta_keywords: string, focus_keyword: string}
     */
    public function generateProductSeoDefaults(Product $product): array
    {
        $settings = $this->getSettings();
        $categoryName = $product->category?->name ?? 'Handbag';
        $priceFormatted = '৳'.number_format((float) $product->price, 0);

        $focusKeyword = Str::lower(trim($product->title));
        if (! str_contains($focusKeyword, 'bag') && ! str_contains($focusKeyword, 'tote')) {
            $focusKeyword .= ' '.Str::lower($categoryName);
        }

        $metaTitle = Str::limit("{$product->title} — Buy Online in Bangladesh ({$priceFormatted}) | {$settings['seo_title_suffix']}", 68, '');

        $summary = trim(strip_tags((string) ($product->short_description ?: $product->description)));
        $baseDesc = $summary
            ? "{$summary} Price: {$priceFormatted}."
            : "Shop {$product->title} ({$categoryName}) at {$priceFormatted} from {$settings['site_name']}.";

        $metaDescription = Str::limit($baseDesc.' Cash on Delivery all over Bangladesh & 7-day easy exchange.', 158, '...');

        $keywords = array_filter(array_unique([
            $product->title,
            "{$product->title} price in bangladesh",
            $categoryName,
            "{$categoryName} bangladesh",
            'tote bag',
            'tote bag bangladesh',
            'ladies handbag bd',
            $settings['site_name'],
        ]));

        return [
            'meta_title' => $metaTitle,
            'meta_description' => $metaDescription,
            'meta_keywords' => implode(', ', $keywords),
            'focus_keyword' => Str::limit($focusKeyword, 80, ''),
        ];
    }

    /**
     * Generate smart, Bangladesh-targeted SEO defaults for a Category.
     *
     * @return array{meta_title: string, meta_description: string, meta_keywords: string}
     */
    public function generateCategorySeoDefaults(Category $category): array
    {
        $settings = $this->getSettings();
        $name = $category->name;

        $metaTitle = Str::limit("{$name} Collection — Buy {$name} Online in Bangladesh | {$settings['seo_title_suffix']}", 68, '');

        $baseDesc = trim(strip_tags((string) $category->description));
        if ($baseDesc === '') {
            $baseDesc = "Explore stylish {$name} at {$settings['site_name']}.";
        }
        $metaDescription = Str::limit($baseDesc.' Fast delivery across Dhaka & Bangladesh with Cash on Delivery.', 158, '...');

        $keywords = implode(', ', array_unique([
            $name,
            "{$name} bangladesh",
            "{$name} price in bd",
            "buy {$name} online dhaka",
            'tote bag',
            'ladies handbag bangladesh',
            $settings['site_name'],
        ]));

        return [
            'meta_title' => $metaTitle,
            'meta_description' => $metaDescription,
            'meta_keywords' => $keywords,
        ];
    }

    /**
     * Build a BreadcrumbList schema array.
     *
     * @param  array<int, array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    protected function buildBreadcrumbSchema(array $items): array
    {
        $elements = [];
        foreach ($items as $index => $item) {
            $elements[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $elements,
        ];
    }
}
