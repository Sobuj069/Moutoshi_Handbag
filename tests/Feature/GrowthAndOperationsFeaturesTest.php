<?php

namespace Tests\Feature;

use App\Models\BlockedCustomer;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\PatcheeDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GrowthAndOperationsFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PatcheeDataSeeder::class);
    }

    public function test_floating_whatsapp_widget_is_product_aware(): void
    {
        Setting::set('phone', '01721551970');
        $product = Product::where('is_active', true)->firstOrFail();

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('https://wa.me/8801721551970?text=', false);

        $this->get(route('product.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('https://wa.me/8801721551970?text=', false)
            ->assertSee(rawurlencode($product->title), false);
    }

    public function test_admin_can_bulk_print_thermal_and_a4_packing_labels(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();
        $product = Product::where('is_active', true)->firstOrFail();

        $o1 = Order::create([
            'order_number' => 'MH-LBL01',
            'customer_name' => 'Samira Islam',
            'customer_phone' => '01711112222',
            'delivery_address' => 'Gulshan 1, Dhaka',
            'city_zone' => 'inside_dhaka',
            'subtotal' => 950,
            'delivery_charge' => 80,
            'discount' => 0,
            'total' => 1030,
            'payment_method' => 'cash_on_delivery',
            'order_status' => 'pending',
        ]);
        $o1->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->title,
            'price' => 950,
            'quantity' => 1,
            'total' => 950,
        ]);

        $o2 = Order::create([
            'order_number' => 'MH-LBL02',
            'customer_name' => 'Tania Akter',
            'customer_phone' => '01833334444',
            'delivery_address' => 'Rajshahi Sadar',
            'city_zone' => 'outside_dhaka',
            'subtotal' => 1200,
            'delivery_charge' => 130,
            'discount' => 0,
            'total' => 1330,
            'payment_method' => 'cash_on_delivery',
            'order_status' => 'processing',
        ]);
        $o2->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->title,
            'price' => 1200,
            'quantity' => 1,
            'total' => 1200,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.bulk-labels', ['ids' => "{$o1->id},{$o2->id}", 'layout' => 'thermal']))
            ->assertStatus(200)
            ->assertSee('layout-thermal')
            ->assertSee('#MH-LBL01')
            ->assertSee('#MH-LBL02')
            ->assertSee('Samira Islam')
            ->assertSee('Tania Akter');

        $this->actingAs($admin)
            ->get(route('admin.orders.bulk-labels', ['ids' => "{$o1->id},{$o2->id}", 'layout' => 'a4']))
            ->assertStatus(200)
            ->assertSee('layout-a4')
            ->assertSee('a4-page');
    }

    public function test_coupon_system_works_end_to_end_from_admin_to_checkout(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();
        $product = Product::where('is_active', true)->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.coupons.store'), [
                'code' => 'EID100',
                'type' => 'fixed',
                'value' => 100,
                'min_order_amount' => 500,
                'usage_limit' => 5,
            ])
            ->assertRedirect();

        $coupon = Coupon::where('code', 'EID100')->firstOrFail();
        $this->assertTrue($coupon->is_active);

        // Customer adds product and applies coupon on checkout
        $this->postJson('/cart/add', [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertStatus(200);

        $this->postJson(route('checkout.apply-coupon'), [
            'coupon_code' => 'eid100',
            'city_zone' => 'inside_dhaka',
        ])->assertStatus(200)->assertJson([
            'success' => true,
            'code' => 'EID100',
            'discount' => 100,
        ]);

        $this->post(route('checkout.process'), [
            'customer_name' => 'Coupon Buyer',
            'customer_phone' => '01799001122',
            'delivery_address' => 'Dhanmondi 15, Dhaka',
            'city_zone' => 'inside_dhaka',
            'payment_method' => 'cash_on_delivery',
            'coupon_code' => 'EID100',
        ])->assertRedirect();

        $order = Order::where('customer_name', 'Coupon Buyer')->latest('id')->firstOrFail();
        $this->assertSame('EID100', $order->coupon_code);
        $this->assertEquals(100.0, (float) $order->discount);
        $this->assertEquals(((float) $order->subtotal + (float) $order->delivery_charge) - 100.0, (float) $order->total);
        $this->assertSame(1, $coupon->fresh()->used_count);
    }

    public function test_ip_and_phone_blocklist_prevents_fake_orders_and_counts_hits(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();
        $product = Product::where('is_active', true)->firstOrFail();

        $fakeOrder = Order::create([
            'order_number' => 'MH-FAKE01',
            'customer_name' => 'Fake Buyer',
            'customer_phone' => '01766554433',
            'customer_ip' => '203.0.113.99',
            'delivery_address' => 'Fake Address',
            'city_zone' => 'inside_dhaka',
            'subtotal' => 800,
            'delivery_charge' => 80,
            'discount' => 0,
            'total' => 880,
            'payment_method' => 'cash_on_delivery',
            'order_status' => 'cancelled',
        ]);

        // Admin blocks phone & IP in 1 click from order
        $this->actingAs($admin)
            ->post(route('admin.orders.block', $fakeOrder->id))
            ->assertRedirect();

        $this->assertDatabaseHas('blocked_customers', ['type' => 'phone', 'value' => '01766554433']);
        $this->assertDatabaseHas('blocked_customers', ['type' => 'ip', 'value' => '203.0.113.99']);

        // Blocked phone tries quick-checkout with +88 format -> rejected!
        $this->post(route('checkout.quick'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'customer_name' => 'Fake Retry',
            'customer_phone' => '+8801766554433',
            'delivery_address' => 'Mirpur, Dhaka',
            'city_zone' => 'inside_dhaka',
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseMissing('orders', ['customer_name' => 'Fake Retry']);
        $entry = BlockedCustomer::where('type', 'phone')->where('value', '01766554433')->firstOrFail();
        $this->assertSame(1, $entry->hits_count);
    }

    public function test_meta_conversions_api_dispatches_funnel_events_and_admin_test(): void
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['events_received' => 1], 200),
        ]);

        Setting::set('seo_fb_pixel_id', '987654321012345');
        Setting::set('meta_capi_access_token', 'EAA_CAPI_TEST_TOKEN');
        Setting::set('meta_capi_test_event_code', 'TEST999');

        $admin = User::where('is_admin', true)->firstOrFail();
        $product = Product::where('is_active', true)->firstOrFail();

        // Admin test CAPI endpoint
        $this->actingAs($admin)
            ->postJson(route('admin.settings.test-meta-capi'), [
                'seo_fb_pixel_id' => '987654321012345',
                'meta_capi_access_token' => 'EAA_CAPI_TEST_TOKEN',
                'meta_capi_test_event_code' => 'TEST999',
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        // Storefront funnel: ViewContent -> AddToCart -> InitiateCheckout -> Purchase
        $this->get(route('product.show', $product->slug))->assertStatus(200);
        $this->postJson('/cart/add', ['product_id' => $product->id, 'quantity' => 1])->assertStatus(200);
        $this->get('/checkout')->assertStatus(200);
        $this->post(route('checkout.process'), [
            'customer_name' => 'Meta Buyer',
            'customer_phone' => '01788776655',
            'customer_email' => 'meta@example.com',
            'delivery_address' => 'Uttara, Dhaka',
            'city_zone' => 'inside_dhaka',
            'payment_method' => 'cash_on_delivery',
        ])->assertRedirect();

        $eventsSent = collect(Http::recorded())
            ->map(fn (array $pair): ?string => $pair[0]['data'][0]['event_name'] ?? null)
            ->filter()
            ->values()
            ->all();

        $this->assertContains('PageView', $eventsSent);
        $this->assertContains('ViewContent', $eventsSent);
        $this->assertContains('AddToCart', $eventsSent);
        $this->assertContains('InitiateCheckout', $eventsSent);
        $this->assertContains('Purchase', $eventsSent);
    }
}
