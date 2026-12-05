<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\PatcheeDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PatcheeDataSeeder::class);
    }

    public function test_homepage_contains_dynamic_seo_meta_canonical_og_and_json_ld(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('<link rel="canonical"', false);
        $response->assertSee('property="og:title"', false);
        $response->assertSee('name="twitter:card"', false);
        $response->assertSee('application/ld+json', false);
        $response->assertSee('"@type":"Store"', false);
        $response->assertSee('"@type":"WebSite"', false);
        $response->assertSee('SearchAction', false);
        $response->assertSee('tote bag', false);
    }

    public function test_product_page_outputs_product_schema_and_custom_seo_fields(): void
    {
        $product = Product::firstOrFail();
        $product->update([
            'focus_keyword' => 'canvas tote bag bangladesh',
            'meta_title' => 'Floral Canvas Tote Bag BD — Buy Online | Moutoshi Handbag',
            'meta_description' => 'Order the Floral Canvas Tote Bag in Bangladesh with Cash on Delivery and 7-day easy exchange.',
            'meta_keywords' => 'canvas tote bag bangladesh, floral tote bag, ladies bag bd',
        ]);

        $response = $this->get('/products/'.$product->slug);

        $response->assertStatus(200);
        $response->assertSee('<title>Floral Canvas Tote Bag BD — Buy Online | Moutoshi Handbag</title>', false);
        $response->assertSee('Order the Floral Canvas Tote Bag in Bangladesh with Cash on Delivery', false);
        $response->assertSee('"@type":"Product"', false);
        $response->assertSee('"priceCurrency":"BDT"', false);
        $response->assertSee('"@type":"BreadcrumbList"', false);
        $response->assertSee('property="product:price:currency" content="BDT"', false);
    }

    public function test_collection_and_search_noindex_rules_work_dynamically(): void
    {
        $category = Category::where('slug', 'tote-bags')->firstOrFail();
        $category->update([
            'meta_title' => 'Tote Bags in Bangladesh | Canvas & Embroidered Totes',
            'meta_description' => 'Shop washable canvas tote bags in Dhaka and all over Bangladesh.',
            'meta_keywords' => 'tote bag, canvas tote bag bangladesh',
        ]);

        $cleanResponse = $this->get('/collections/tote-bags');
        $cleanResponse->assertStatus(200);
        $cleanResponse->assertSee('<title>Tote Bags in Bangladesh | Canvas &amp; Embroidered Totes</title>', false);
        $cleanResponse->assertSee('content="index, follow, max-image-preview:large"', false);
        $cleanResponse->assertSee('"@type":"CollectionPage"', false);

        $searchResponse = $this->get('/search?q=tote');
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('content="noindex, follow"', false);

        $sortedResponse = $this->get('/collections/tote-bags?sort=price-asc');
        $sortedResponse->assertStatus(200);
        $sortedResponse->assertSee('content="noindex, follow"', false);
    }

    public function test_faq_and_blog_pages_render_structured_data(): void
    {
        $faqResponse = $this->get('/pages/faqs');
        $faqResponse->assertStatus(200);
        $faqResponse->assertSee('"@type":"FAQPage"', false);

        $blogResponse = $this->get('/blogs/news-insights/best-canvas-tote-bags-in-bangladesh');
        $blogResponse->assertStatus(200);
        $blogResponse->assertSee('"@type":"BlogPosting"', false);
        $blogResponse->assertSee('property="og:type" content="article"', false);
    }

    public function test_utility_and_checkout_pages_have_noindex_meta(): void
    {
        $this->get('/cart')->assertStatus(200)->assertSee('content="noindex, nofollow"', false);
        $this->get('/checkout')->assertStatus(200)->assertSee('content="noindex, nofollow"', false);
        $this->get('/track-order')->assertStatus(200)->assertSee('content="noindex, nofollow"', false);
        $this->get('/customer/login')->assertStatus(200)->assertSee('content="noindex, nofollow"', false);
    }

    public function test_dynamic_sitemap_and_robots_txt_work_and_exclude_inactive_products(): void
    {
        $activeProduct = Product::where('is_active', true)->firstOrFail();
        $draftProduct = Product::create([
            'category_id' => $activeProduct->category_id,
            'title' => 'Hidden Draft Bag',
            'slug' => 'hidden-draft-bag-test',
            'price' => 900,
            'stock' => 10,
            'is_active' => false,
        ]);

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertStatus(200);
        $sitemap->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $sitemap->assertSee('/collections/tote-bags', false);
        $sitemap->assertSee('/products/'.$activeProduct->slug, false);
        $sitemap->assertSee('<image:image>', false);
        $sitemap->assertDontSee($draftProduct->slug, false);

        $robots = $this->get('/robots.txt');
        $robots->assertStatus(200);
        $robots->assertSee('User-agent: *', false);
        $robots->assertSee('Disallow: /admin', false);
        $robots->assertSee('Sitemap:', false);
        $robots->assertSee('/sitemap.xml', false);
    }

    public function test_admin_can_manage_seo_settings_and_auto_generate_missing_seo(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/seo')
            ->assertStatus(200)
            ->assertSee('Dynamic SEO &amp; Google Ranking Manager', false);

        $this->actingAs($admin)
            ->post('/admin/seo', [
                'seo_home_title' => 'Top Tote Bags BD | Moutoshi Handbag Official',
                'seo_home_description' => 'Buy the best canvas tote bags and ladies handbags in Bangladesh.',
                'seo_home_keywords' => 'tote bag, bag bangladesh, moutoshi handbag',
                'seo_title_suffix' => 'Moutoshi Handbag',
                'seo_organization_name' => 'Moutoshi Handbag',
                'seo_city' => 'Dhaka',
                'seo_country' => 'BD',
                'seo_google_verification' => 'google-test-token-123',
                'seo_ga4_id' => 'G-TEST123456',
                'seo_schema_enabled' => '1',
                'seo_robots_txt' => "User-agent: *\nDisallow: /admin\nSitemap: https://moutoshihandbag.shop/sitemap.xml",
            ])
            ->assertRedirect();

        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('<title>Top Tote Bags BD | Moutoshi Handbag Official</title>', false);
        $home->assertSee('name="google-site-verification" content="google-test-token-123"', false);
        $home->assertSee('G-TEST123456', false);

        $this->get('/robots.txt')->assertSee('https://moutoshihandbag.shop/sitemap.xml', false);

        $this->actingAs($admin)
            ->post('/admin/seo/generate-missing')
            ->assertRedirect();

        $missingCount = Product::whereNull('meta_title')->orWhere('meta_title', '')->count();
        $this->assertSame(0, $missingCount);
    }

    public function test_admin_product_and_category_seo_updates_persist_and_render(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();
        $category = Category::firstOrFail();

        $this->actingAs($admin)
            ->put('/admin/categories/'.$category->id, [
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'is_featured' => '1',
                'sort_order' => 1,
                'meta_title' => 'Updated Category SEO Title | Moutoshi Handbag',
                'meta_description' => 'Updated category meta description for tote bags in Bangladesh.',
                'meta_keywords' => 'tote bag bd, updated category keyword',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->get('/collections/'.$category->slug)
            ->assertStatus(200)
            ->assertSee('<title>Updated Category SEO Title | Moutoshi Handbag</title>', false);

        $product = Product::firstOrFail();
        $this->actingAs($admin)
            ->put('/admin/products/'.$product->id, [
                'title' => $product->title,
                'slug' => 'seo-friendly-tote-bag-slug',
                'category_id' => $category->id,
                'sku' => $product->sku,
                'price' => $product->price,
                'stock' => $product->stock,
                'is_active' => '1',
                'focus_keyword' => 'canvas tote bag dhaka',
                'meta_title' => 'SEO Friendly Tote Bag | Moutoshi Handbag',
                'meta_description' => 'Custom meta description for SEO Friendly Tote Bag.',
                'meta_keywords' => 'tote bag, canvas tote bag dhaka',
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->get('/products/seo-friendly-tote-bag-slug')
            ->assertStatus(200)
            ->assertSee('<title>SEO Friendly Tote Bag | Moutoshi Handbag</title>', false);
    }
}
