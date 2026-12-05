<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\SeoService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function __construct(protected SeoService $seoService) {}

    /**
     * Serve dynamic XML sitemap with product & category images for Google Search & Google Images.
     */
    public function index(): Response
    {
        $xml = Cache::remember(SeoService::CACHE_SITEMAP_KEY, 3600, function (): string {
            $categories = Category::orderBy('sort_order')->get();
            $products = Product::where('is_active', true)
                ->with(['images', 'category'])
                ->latest('updated_at')
                ->get();
            $articles = BlogController::getArticles();

            $urls = [];

            // 1. Homepage
            $urls[] = [
                'loc' => route('home'),
                'lastmod' => now()->toAtomString(),
                'changefreq' => 'daily',
                'priority' => '1.0',
                'images' => [],
            ];

            // 2. All Collections
            $urls[] = [
                'loc' => route('shop.index', 'all'),
                'lastmod' => now()->toAtomString(),
                'changefreq' => 'daily',
                'priority' => '0.9',
                'images' => [],
            ];

            // 3. Categories
            foreach ($categories as $category) {
                $images = [];
                if ($category->image) {
                    $images[] = [
                        'loc' => $category->image_url,
                        'title' => $category->name.' — Moutoshi Handbag Bangladesh',
                    ];
                }

                $urls[] = [
                    'loc' => route('shop.index', $category->slug),
                    'lastmod' => ($category->updated_at ?? now())->toAtomString(),
                    'changefreq' => 'daily',
                    'priority' => '0.9',
                    'images' => $images,
                ];
            }

            // 4. Active Products
            foreach ($products as $product) {
                $images = [];
                if ($product->primary_image_url) {
                    $images[] = [
                        'loc' => $product->primary_image_url,
                        'title' => $product->title,
                    ];
                }
                foreach ($product->images as $galleryImg) {
                    if ($galleryImg->url && $galleryImg->url !== $product->primary_image_url) {
                        $images[] = [
                            'loc' => $galleryImg->url,
                            'title' => $product->title,
                        ];
                    }
                }

                $urls[] = [
                    'loc' => route('product.show', $product->slug),
                    'lastmod' => ($product->updated_at ?? now())->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                    'images' => $images,
                ];
            }

            // 5. Blog Index & Articles
            $urls[] = [
                'loc' => route('blog.index'),
                'lastmod' => now()->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.7',
                'images' => [],
            ];

            foreach ($articles as $article) {
                $urls[] = [
                    'loc' => route('blog.show', $article['slug']),
                    'lastmod' => date('c', strtotime((string) ($article['date'] ?? 'now'))),
                    'changefreq' => 'monthly',
                    'priority' => '0.7',
                    'images' => ! empty($article['image']) ? [[
                        'loc' => $this->seoService->absoluteAssetUrl($article['image']),
                        'title' => $article['title'],
                    ]] : [],
                ];
            }

            // 6. Core Content Pages
            $staticRoutes = [
                ['route' => 'page.about', 'priority' => '0.6', 'changefreq' => 'monthly'],
                ['route' => 'page.contact', 'priority' => '0.6', 'changefreq' => 'monthly'],
                ['route' => 'page.faqs', 'priority' => '0.7', 'changefreq' => 'monthly'],
                ['route' => 'page.exchange-policy', 'priority' => '0.5', 'changefreq' => 'monthly'],
                ['route' => 'page.b2b', 'priority' => '0.6', 'changefreq' => 'monthly'],
                ['route' => 'page.founder', 'priority' => '0.5', 'changefreq' => 'monthly'],
                ['route' => 'page.privacy-policy', 'priority' => '0.3', 'changefreq' => 'yearly'],
                ['route' => 'page.terms', 'priority' => '0.3', 'changefreq' => 'yearly'],
            ];

            foreach ($staticRoutes as $item) {
                $urls[] = [
                    'loc' => route($item['route']),
                    'lastmod' => now()->toAtomString(),
                    'changefreq' => $item['changefreq'],
                    'priority' => $item['priority'],
                    'images' => [],
                ];
            }

            return view('seo.sitemap', compact('urls'))->render();
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * Serve dynamic robots.txt configured from Admin SEO Settings.
     */
    public function robots(): Response
    {
        $settings = $this->seoService->getSettings();

        return response($settings['seo_robots_txt'], 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
