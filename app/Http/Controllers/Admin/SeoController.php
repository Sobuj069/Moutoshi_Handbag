<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Services\SeoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SeoController extends Controller
{
    public function __construct(protected SeoService $seoService) {}

    /**
     * Display the dynamic SEO Manager dashboard and configuration form.
     */
    public function index(): View
    {
        $settings = $this->seoService->getSettings();

        $totalProducts = Product::where('is_active', true)->count();
        $productsWithSeo = Product::where('is_active', true)
            ->whereNotNull('meta_title')
            ->where('meta_title', '!=', '')
            ->whereNotNull('meta_description')
            ->where('meta_description', '!=', '')
            ->count();

        $totalCategories = Category::count();
        $categoriesWithSeo = Category::whereNotNull('meta_title')
            ->where('meta_title', '!=', '')
            ->whereNotNull('meta_description')
            ->where('meta_description', '!=', '')
            ->count();

        $sitemapUrl = route('seo.sitemap');
        $robotsUrl = route('seo.robots');
        $appUrl = rtrim(url('/'), '/');
        $isLocalUrl = str_contains($appUrl, 'localhost') || str_contains($appUrl, '127.0.0.1');

        return view('admin.seo.index', compact(
            'settings',
            'totalProducts',
            'productsWithSeo',
            'totalCategories',
            'categoriesWithSeo',
            'sitemapUrl',
            'robotsUrl',
            'appUrl',
            'isLocalUrl'
        ));
    }

    /**
     * Save global dynamic SEO settings.
     */
    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'seo_home_title' => 'required|string|max:160',
            'seo_home_description' => 'required|string|max:320',
            'seo_home_keywords' => 'nullable|string|max:500',
            'seo_title_suffix' => 'required|string|max:80',
            'seo_default_og_image' => 'nullable|string|max:500',
            'seo_default_og_image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'seo_home_intro_heading' => 'nullable|string|max:200',
            'seo_home_intro_text' => 'nullable|string|max:1500',
            'seo_organization_name' => 'required|string|max:120',
            'seo_city' => 'required|string|max:80',
            'seo_country' => 'required|string|max:10',
            'seo_price_range' => 'nullable|string|max:60',
            'seo_google_verification' => 'nullable|string|max:120',
            'seo_bing_verification' => 'nullable|string|max:120',
            'seo_facebook_domain_verification' => 'nullable|string|max:120',
            'seo_ga4_id' => 'nullable|string|max:60',
            'seo_gtm_id' => 'nullable|string|max:60',
            'seo_fb_pixel_id' => 'nullable|string|max:60',
            'seo_robots_txt' => 'nullable|string|max:4000',
        ]);

        $keys = [
            'seo_home_title',
            'seo_home_description',
            'seo_home_keywords',
            'seo_title_suffix',
            'seo_default_og_image',
            'seo_home_intro_heading',
            'seo_home_intro_text',
            'seo_organization_name',
            'seo_city',
            'seo_country',
            'seo_price_range',
            'seo_google_verification',
            'seo_bing_verification',
            'seo_facebook_domain_verification',
            'seo_ga4_id',
            'seo_gtm_id',
            'seo_fb_pixel_id',
            'seo_robots_txt',
        ];

        foreach ($keys as $key) {
            if ($request->has($key)) {
                Setting::set($key, trim((string) $request->input($key, '')));
            }
        }

        Setting::set('seo_schema_enabled', $request->boolean('seo_schema_enabled') ? '1' : '0');

        if ($request->hasFile('seo_default_og_image_file')) {
            $path = $request->file('seo_default_og_image_file')->store('seo', 'public');
            $uploadsDir = public_path('uploads/seo');
            if (! is_dir($uploadsDir)) {
                @mkdir($uploadsDir, 0755, true);
            }
            @copy(storage_path('app/public/'.$path), $uploadsDir.'/'.basename($path));
            Setting::set('seo_default_og_image', 'storage/'.$path);
        }

        $this->seoService->clearCache();

        return back()->with('success', 'SEO settings updated and sitemap cache refreshed.');
    }

    /**
     * Auto-generate optimized SEO meta titles, descriptions, and keywords for products & categories missing SEO data.
     */
    public function generateMissing(): RedirectResponse
    {
        $updatedProducts = 0;
        $updatedCategories = 0;

        Product::with('category')->chunkById(50, function ($products) use (&$updatedProducts): void {
            foreach ($products as $product) {
                if (empty($product->meta_title) || empty($product->meta_description) || empty($product->meta_keywords)) {
                    $defaults = $this->seoService->generateProductSeoDefaults($product);
                    $product->update([
                        'meta_title' => $product->meta_title ?: $defaults['meta_title'],
                        'meta_description' => $product->meta_description ?: $defaults['meta_description'],
                        'meta_keywords' => $product->meta_keywords ?: $defaults['meta_keywords'],
                        'focus_keyword' => $product->focus_keyword ?: $defaults['focus_keyword'],
                    ]);
                    $updatedProducts++;
                }
            }
        });

        foreach (Category::all() as $category) {
            if (empty($category->meta_title) || empty($category->meta_description) || empty($category->meta_keywords)) {
                $defaults = $this->seoService->generateCategorySeoDefaults($category);
                $category->update([
                    'meta_title' => $category->meta_title ?: $defaults['meta_title'],
                    'meta_description' => $category->meta_description ?: $defaults['meta_description'],
                    'meta_keywords' => $category->meta_keywords ?: $defaults['meta_keywords'],
                ]);
                $updatedCategories++;
            }
        }

        $this->seoService->clearCache();

        return back()->with('success', "Auto-generated SEO metadata for {$updatedProducts} product(s) and {$updatedCategories} category(ies).");
    }

    /**
     * Reset robots.txt content to the recommended default rules.
     */
    public function resetRobots(): RedirectResponse
    {
        Setting::set('seo_robots_txt', $this->seoService->defaultRobotsTxt());
        $this->seoService->clearCache();

        return back()->with('success', 'robots.txt has been reset to recommended SEO defaults.');
    }
}
