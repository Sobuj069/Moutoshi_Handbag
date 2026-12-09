<?php

namespace Tests\Feature;

use App\Models\AnalyticsEvent;
use App\Models\AnalyticsSession;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\AnalyticsService;
use Database\Seeders\PatcheeDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PatcheeDataSeeder::class);
    }

    public function test_google_referral_product_view_add_to_cart_and_abandoned_checkout_show_in_admin(): void
    {
        $product = Product::where('is_active', true)->firstOrFail();

        // 1. Visitor arrives from Google Search
        $this->withHeaders([
            'Referer' => 'https://www.google.com/search?q=tote+bag+bangladesh',
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X)',
        ])->get('/')->assertStatus(200);

        // 2. Searches for "tote bag"
        $this->get('/search?q=tote+bag')->assertStatus(200);

        // 3. Views product page
        $this->get('/products/'.$product->slug)->assertStatus(200);

        // 4. Adds product to cart
        $this->postJson('/cart/add', [
            'product_id' => $product->id,
            'quantity' => 2,
            'variant' => 'Black',
        ])->assertStatus(200);

        // 5. Reaches checkout but does NOT submit order
        $this->get('/checkout')->assertStatus(200);

        $session = AnalyticsSession::first();
        $this->assertNotNull($session);
        $this->assertSame('Google Search', $session->traffic_source);
        $this->assertSame('mobile', $session->device_type);
        $this->assertSame('checkout', $session->highest_stage);
        $this->assertNotNull($session->reached_checkout_at);
        $this->assertNull($session->purchased_at);

        $this->assertDatabaseHas('analytics_events', [
            'event_type' => 'search',
            'search_query' => 'tote bag',
        ]);
        $this->assertDatabaseHas('analytics_events', [
            'event_type' => 'product_view',
            'product_id' => $product->id,
        ]);
        $this->assertDatabaseHas('analytics_events', [
            'event_type' => 'add_to_cart',
            'product_id' => $product->id,
        ]);
        $this->assertDatabaseHas('analytics_events', [
            'event_type' => 'checkout_start',
        ]);

        // 6. Admin views dashboard and analytics page
        $admin = User::where('is_admin', true)->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertStatus(200)
            ->assertSee('7-DAY CUSTOMER JOURNEY')
            ->assertSee('Google Search')
            ->assertSee($product->title);

        $this->actingAs($admin)
            ->get('/admin/analytics?range=7d')
            ->assertStatus(200)
            ->assertSee('ABANDONED CHECKOUTS (1)')
            ->assertSee('tote bag')
            ->assertSee($product->title);
    }

    public function test_completed_checkout_marks_session_as_purchased_and_removes_from_abandoned(): void
    {
        $product = Product::where('is_active', true)->firstOrFail();

        $this->get('/products/'.$product->slug)->assertStatus(200);
        $this->postJson('/cart/add', [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertStatus(200);
        $this->get('/checkout')->assertStatus(200);

        $this->post('/checkout/order', [
            'customer_name' => 'Nusrat Jahan',
            'customer_phone' => '01711223344',
            'delivery_address' => 'Banani, Dhaka',
            'city_zone' => 'inside_dhaka',
            'payment_method' => 'cash_on_delivery',
        ])->assertRedirect();

        $session = AnalyticsSession::firstOrFail();
        $this->assertSame('purchased', $session->highest_stage);
        $this->assertNotNull($session->purchased_at);
        $this->assertNotNull($session->last_order_number);

        $admin = User::where('is_admin', true)->firstOrFail();
        $this->actingAs($admin)
            ->get('/admin/analytics?range=7d')
            ->assertStatus(200)
            ->assertSee('ABANDONED CHECKOUTS (0)');
    }

    public function test_quick_cod_modal_track_endpoint_records_checkout_start(): void
    {
        $product = Product::where('is_active', true)->firstOrFail();

        $this->get('/')->assertStatus(200);
        $this->postJson('/analytics/track', [
            'event_type' => 'checkout_start',
            'product_id' => $product->id,
        ])->assertStatus(200);

        $this->assertSame(1, AnalyticsEvent::where('event_type', 'checkout_start')->count());
        $session = AnalyticsSession::firstOrFail();
        $this->assertSame('checkout', $session->highest_stage);
        $this->assertNotNull($session->reached_checkout_at);
    }

    public function test_checkout_draft_captures_customer_phone_and_shows_call_and_whatsapp_in_admin(): void
    {
        $product = Product::where('is_active', true)->firstOrFail();

        $this->get('/products/'.$product->slug)->assertStatus(200);

        $this->postJson('/analytics/checkout-draft', [
            'customer_name' => 'Mim Akter',
            'customer_phone' => '01712349876',
            'customer_email' => 'mim@gmail.com',
            'delivery_address' => 'Dhanmondi 27, Dhaka',
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertStatus(200);

        $session = AnalyticsSession::firstOrFail();
        $this->assertSame('Mim Akter', $session->customer_name);
        $this->assertSame('01712349876', $session->customer_phone);
        $this->assertSame('8801712349876', $session->whatsapp_phone);

        $admin = User::where('is_admin', true)->firstOrFail();
        $this->actingAs($admin)
            ->get('/admin/analytics?range=7d')
            ->assertStatus(200)
            ->assertSee('Mim Akter')
            ->assertSee('tel:01712349876', false)
            ->assertSee('https://wa.me/8801712349876', false)
            ->assertSee('Dhanmondi 27, Dhaka');
    }

    public function test_first_time_cart_phone_capture_tracks_abandoned_cart_and_autofills_editable_checkout(): void
    {
        $product = Product::where('is_active', true)->firstOrFail();

        // 1. Visitor saves phone on first Add-to-Cart
        $this->postJson('/cart/phone', [
            'customer_phone' => '+880 1721-551970',
        ])->assertStatus(200)->assertJson([
            'success' => true,
            'customer_phone' => '01721551970',
        ]);

        // 2. Cart data exposes saved phone so 2nd Add-to-Cart does not ask again
        $this->getJson('/cart/data')
            ->assertStatus(200)
            ->assertJson(['customer_phone' => '01721551970']);

        // 3. Add to cart records session with captured phone (trackable in Abandoned Carts)
        $this->postJson('/cart/add', [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertStatus(200);

        $session = AnalyticsSession::firstOrFail();
        $this->assertSame('01721551970', $session->customer_phone);
        $this->assertSame('add_to_cart', $session->highest_stage);

        // Admin sees captured phone + Call & WhatsApp buttons in Abandoned Carts
        $admin = User::where('is_admin', true)->firstOrFail();
        $this->actingAs($admin)
            ->get('/admin/analytics?range=7d')
            ->assertStatus(200)
            ->assertSee('01721551970')
            ->assertSee('tel:01721551970', false)
            ->assertSee('https://wa.me/8801721551970', false);
    }

    public function test_checkout_uses_saved_cart_phone_when_blank_and_allows_customer_to_change_it(): void
    {
        $product = Product::where('is_active', true)->firstOrFail();

        $this->postJson('/cart/phone', ['customer_phone' => '01721551970'])->assertStatus(200);
        $this->postJson('/cart/add', ['product_id' => $product->id, 'quantity' => 1])->assertStatus(200);

        // Checkout page auto-fills saved phone and shows editable helper (and never leaks broken x-data JS)
        $this->get('/checkout')
            ->assertStatus(200)
            ->assertSee('01721551970')
            ->assertSee('Auto-filled')
            ->assertDontSee('}, 700); } }">', false);

        // Product page and Cart page render cleanly with Alpine modal handlers intact
        $this->get('/products/'.$product->slug)
            ->assertStatus(200)
            ->assertSee('quickOrderModalManager()', false)
            ->assertSee('ADD TO BAG')
            ->assertSee('BUY IT NOW');

        $this->get('/cart')
            ->assertStatus(200)
            ->assertSee('PROCEED TO CHECKOUT');

        // Submitting checkout with blank phone still succeeds using saved cart phone
        $this->post('/checkout/order', [
            'customer_name' => 'Farhana Yasmin',
            'customer_phone' => '',
            'delivery_address' => 'Banani, Dhaka',
            'city_zone' => 'inside_dhaka',
            'payment_method' => 'cash_on_delivery',
        ])->assertRedirect();

        $firstOrder = Order::where('customer_name', 'Farhana Yasmin')->latest('id')->firstOrFail();
        $this->assertSame('01721551970', $firstOrder->customer_phone);

        // Customer can also change the phone number on another order
        $this->postJson('/cart/add', ['product_id' => $product->id, 'quantity' => 1])->assertStatus(200);
        $this->post('/checkout/order', [
            'customer_name' => 'Farhana Changed',
            'customer_phone' => '01899887766',
            'delivery_address' => 'Uttara, Dhaka',
            'city_zone' => 'inside_dhaka',
            'payment_method' => 'cash_on_delivery',
        ])->assertRedirect();

        $secondOrder = Order::where('customer_name', 'Farhana Changed')->latest('id')->firstOrFail();
        $this->assertSame('01899887766', $secondOrder->customer_phone);
    }

    public function test_bots_admin_visits_prefetch_and_cookieless_duplicates_do_not_inflate_visitors(): void
    {
        // 1. Bots and empty User-Agent must be ignored
        $botAgents = [
            '',
            'curl/8.4.0',
            'Mozilla/5.0 AppleWebKit/537.36 (compatible; GPTBot/1.0; +https://openai.com/gptbot)',
            'meta-externalagent/1.1 (+https://developers.facebook.com/docs/sharing/webmasters/crawler)',
            'Mozilla/5.0 (Linux; Android 11) Chrome-Lighthouse PageSpeed',
        ];

        foreach ($botAgents as $ua) {
            $this->withHeaders(['User-Agent' => $ua])
                ->get('/')
                ->assertStatus(200);
        }

        // 2. Browser speculative prefetch must be ignored
        $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/125.0.0.0',
            'Sec-Purpose' => 'prefetch',
        ])->get('/')->assertStatus(200);

        // 3. Logged-in Admin checking storefront must NOT be counted as a visitor
        $this->flushHeaders();
        $admin = User::where('is_admin', true)->firstOrFail();
        $this->actingAs($admin)
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/125.0.0.0'])
            ->get('/')
            ->assertStatus(200);

        $this->assertSame(0, AnalyticsSession::count());

        // 4. Same human IP + User-Agent visiting twice with completely separate sessions (cookie-less / reset) deduplicates into 1 visitor
        auth()->logout();
        $this->flushHeaders();
        $humanUa = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_4 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1';

        $this->withServerVariables(['REMOTE_ADDR' => '103.191.240.55'])
            ->withHeaders(['User-Agent' => $humanUa])
            ->get('/')
            ->assertStatus(200);

        $this->flushSession();

        $this->withServerVariables(['REMOTE_ADDR' => '103.191.240.55'])
            ->withHeaders(['User-Agent' => $humanUa])
            ->get('/collections')
            ->assertStatus(200);

        $this->assertSame(1, AnalyticsSession::count());
    }

    public function test_historical_bots_and_duplicates_are_filtered_and_can_be_purged_from_admin(): void
    {
        // Seed 1 real visitor, 2 historical bot sessions, and 1 duplicate cookie-less session
        AnalyticsSession::create([
            'session_id' => 'real-human-1',
            'traffic_source' => 'Facebook',
            'device_type' => 'mobile',
            'ip_address' => '103.10.10.1',
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Safari/604.1',
            'highest_stage' => 'product_view',
            'last_activity_at' => now(),
        ]);
        AnalyticsSession::create([
            'session_id' => 'dup-human-1',
            'traffic_source' => 'Direct',
            'device_type' => 'mobile',
            'ip_address' => '103.10.10.1',
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Safari/604.1',
            'highest_stage' => 'visit',
            'last_activity_at' => now()->subMinutes(5),
        ]);
        AnalyticsSession::create([
            'session_id' => 'bot-gpt-1',
            'traffic_source' => 'Direct',
            'device_type' => 'desktop',
            'ip_address' => '40.77.167.1',
            'user_agent' => 'GPTBot/1.0',
            'highest_stage' => 'visit',
            'last_activity_at' => now(),
        ]);
        AnalyticsSession::create([
            'session_id' => 'bot-empty-ua',
            'traffic_source' => 'Direct',
            'device_type' => 'desktop',
            'ip_address' => '40.77.167.2',
            'user_agent' => '',
            'highest_stage' => 'visit',
            'last_activity_at' => now(),
        ]);

        $report = app(AnalyticsService::class)->getReport(7);
        $this->assertSame(1, $report['funnel']['visitors']);
        $this->assertSame(3, $report['filtered_noise_count']);

        $admin = User::where('is_admin', true)->firstOrFail();
        $this->actingAs($admin)
            ->post('/admin/analytics/cleanup')
            ->assertRedirect();

        $this->assertSame(1, AnalyticsSession::count());
        $this->assertDatabaseHas('analytics_sessions', ['session_id' => 'real-human-1']);
    }

    public function test_redesigned_full_width_admin_table_pages_render_cleanly(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/categories')
            ->assertStatus(200)
            ->assertSee('Add Category')
            ->assertSee('categoriesManager()', false);

        $this->actingAs($admin)
            ->get('/admin/coupons')
            ->assertStatus(200)
            ->assertSee('New Coupon')
            ->assertSee('couponsManager()', false);

        $this->actingAs($admin)
            ->get('/admin/blocklist')
            ->assertStatus(200)
            ->assertSee('Block Phone / IP')
            ->assertSee('blocklistManager()', false);

        $this->actingAs($admin)
            ->get('/admin/banners')
            ->assertStatus(200)
            ->assertSee('Add Slide')
            ->assertSee('bannersManager()', false);
    }
}
