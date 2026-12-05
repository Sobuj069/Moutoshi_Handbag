<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\PatcheeDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PatcheeDataSeeder::class);
    }

    public function test_checkout_order_sends_confirmation_email_and_meta_whatsapp_message(): void
    {
        Mail::fake();
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test123']]], 200),
        ]);

        Setting::set('whatsapp_enabled', '1');
        Setting::set('whatsapp_provider', 'meta_cloud');
        Setting::set('whatsapp_phone_number_id', '123456789012345');
        Setting::set('whatsapp_access_token', 'EAA_TEST_TOKEN');

        $product = Product::where('is_active', true)->firstOrFail();

        $this->postJson('/cart/add', [
            'product_id' => $product->id,
            'quantity' => 1,
            'variant' => 'Black',
        ])->assertStatus(200);

        $response = $this->post('/checkout/order', [
            'customer_name' => 'Sadia Afrin',
            'customer_phone' => '01711998877',
            'customer_email' => 'sadia@gmail.com',
            'delivery_address' => 'Uttara Sector 7, Dhaka',
            'city_zone' => 'inside_dhaka',
            'payment_method' => 'cash_on_delivery',
        ]);

        $order = Order::where('customer_phone', '01711998877')->latest('id')->firstOrFail();
        $response->assertRedirect(route('order.success', $order->order_number));

        Mail::assertSent(OrderConfirmationMail::class, function (OrderConfirmationMail $mail) use ($order): bool {
            return $mail->hasTo('sadia@gmail.com') && $mail->order->order_number === $order->order_number;
        });

        Http::assertSent(function ($request) use ($order): bool {
            return str_contains($request->url(), 'graph.facebook.com/v21.0/123456789012345/messages')
                && $request['to'] === '8801711998877'
                && str_contains($request['text']['body'], $order->order_number);
        });
    }

    public function test_quick_order_sends_confirmation_email_and_ultramsg_whatsapp(): void
    {
        Mail::fake();
        Http::fake([
            'https://api.ultramsg.com/*' => Http::response(['sent' => 'true', 'id' => 999], 200),
        ]);

        Setting::set('whatsapp_enabled', '1');
        Setting::set('whatsapp_provider', 'ultramsg');
        Setting::set('whatsapp_instance_id', 'instance9999');
        Setting::set('whatsapp_token', 'ultra_secret_token');

        $product = Product::where('is_active', true)->firstOrFail();

        $response = $this->post('/quick-checkout', [
            'product_id' => $product->id,
            'quantity' => 2,
            'variant' => 'Beige',
            'customer_name' => 'Raisa Tabassum',
            'customer_phone' => '01811223344',
            'customer_email' => 'raisa@gmail.com',
            'delivery_address' => 'Agrabad, Chattogram',
            'city_zone' => 'outside_dhaka',
        ]);

        $order = Order::where('customer_phone', '01811223344')->latest('id')->firstOrFail();
        $response->assertRedirect(route('order.success', $order->order_number));

        Mail::assertSent(OrderConfirmationMail::class, fn (OrderConfirmationMail $mail): bool => $mail->hasTo('raisa@gmail.com'));

        Http::assertSent(function ($request) use ($order): bool {
            return str_contains($request->url(), 'api.ultramsg.com/instance9999/messages/chat')
                && $request['to'] === '8801811223344'
                && str_contains($request['body'], $order->order_number);
        });
    }

    public function test_admin_can_test_whatsapp_and_see_whatsapp_button_on_order_page(): void
    {
        Http::fake([
            'https://wa-gateway.example.com/*' => Http::response(['ok' => true], 200),
        ]);

        $admin = User::where('is_admin', true)->firstOrFail();

        $this->actingAs($admin)
            ->postJson('/admin/settings/test-whatsapp', [
                'test_phone' => '01755667788',
                'whatsapp_provider' => 'webhook',
                'whatsapp_webhook_url' => 'https://wa-gateway.example.com/send',
                'whatsapp_webhook_token' => 'secret123',
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertSame('1', Setting::get('whatsapp_enabled'));
        $this->assertSame('webhook', Setting::get('whatsapp_provider'));

        $order = Order::firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order->id))
            ->assertStatus(200)
            ->assertSee('WhatsApp Customer')
            ->assertSee('Copy WhatsApp Invoice');
    }

    public function test_whatsapp_message_uses_official_invoice_layout_and_bulk_queue_works(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();
        $product = Product::where('is_active', true)->firstOrFail();

        $orderOne = Order::create([
            'order_number' => 'MH-BULK01',
            'customer_name' => 'Farhana Akter',
            'customer_phone' => '01712345678',
            'delivery_address' => 'Banani Road 11, Dhaka',
            'city_zone' => 'inside_dhaka',
            'subtotal' => 1500,
            'delivery_charge' => 70,
            'discount' => 100,
            'total' => 1470,
            'payment_method' => 'cash_on_delivery',
            'order_status' => 'pending',
        ]);
        $orderOne->items()->create([
            'product_id' => $product->id,
            'product_name' => 'Moutoshi Classic Tote',
            'variant_name' => 'Cream',
            'price' => 750,
            'quantity' => 2,
            'total' => 1500,
        ]);

        $orderTwo = Order::create([
            'order_number' => 'MH-BULK02',
            'customer_name' => 'Nusrat Jahan',
            'customer_phone' => '01812345678',
            'delivery_address' => 'Zindabazar, Sylhet',
            'city_zone' => 'outside_dhaka',
            'subtotal' => 900,
            'delivery_charge' => 130,
            'discount' => 0,
            'total' => 1030,
            'payment_method' => 'cash_on_delivery',
            'order_status' => 'processing',
        ]);
        $orderTwo->items()->create([
            'product_id' => $product->id,
            'product_name' => 'Moutoshi Mini Crossbody',
            'variant_name' => 'Black',
            'price' => 900,
            'quantity' => 1,
            'total' => 900,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertStatus(200)
            ->assertSee('Bulk WhatsApp Invoice Sender')
            ->assertSee('MH-BULK01')
            ->assertSee('MH-BULK02');

        $queueResponse = $this->actingAs($admin)
            ->postJson(route('admin.orders.bulk-whatsapp'), [
                'order_ids' => [$orderOne->id, $orderTwo->id],
                'send_via_api' => false,
            ])
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'mode' => 'queue',
            ]);

        $items = $queueResponse->json('items');
        $this->assertCount(2, $items);
        $this->assertStringContainsString('MOUTOSHI HANDBAG', $items[0]['message']);
        $this->assertStringContainsString('Official Order Invoice', $items[0]['message']);
        $this->assertStringContainsString('#MH-BULK01', $items[0]['message']);
        $this->assertStringContainsString('BILL TO', $items[0]['message']);
        $this->assertStringContainsString('ORDER ITEMS', $items[0]['message']);
        $this->assertStringContainsString('TOTAL PAYABLE: ৳1,470', $items[0]['message']);
        $this->assertStringContainsString('Discount: -৳100', $items[0]['message']);
        $this->assertStringStartsWith('https://wa.me/8801712345678?text=', $items[0]['wa_url']);
        $this->assertStringStartsWith('https://wa.me/8801812345678?text=', $items[1]['wa_url']);
    }

    public function test_admin_can_auto_send_bulk_whatsapp_invoices_via_api(): void
    {
        Http::fake([
            'https://wa-gateway.example.com/*' => Http::response(['ok' => true], 200),
        ]);

        Setting::set('whatsapp_enabled', '1');
        Setting::set('whatsapp_provider', 'webhook');
        Setting::set('whatsapp_webhook_url', 'https://wa-gateway.example.com/bulk-send');

        $admin = User::where('is_admin', true)->firstOrFail();
        $product = Product::where('is_active', true)->firstOrFail();

        $orderOne = Order::create([
            'order_number' => 'MH-API01',
            'customer_name' => 'Tasnim Rahman',
            'customer_phone' => '01911223344',
            'delivery_address' => 'Mirpur 10, Dhaka',
            'city_zone' => 'inside_dhaka',
            'subtotal' => 1200,
            'delivery_charge' => 70,
            'discount' => 0,
            'total' => 1270,
            'payment_method' => 'cash_on_delivery',
            'order_status' => 'pending',
        ]);
        $orderOne->items()->create([
            'product_id' => $product->id,
            'product_name' => 'Moutoshi Shoulder Bag',
            'price' => 1200,
            'quantity' => 1,
            'total' => 1200,
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.orders.bulk-whatsapp'), [
                'order_ids' => [$orderOne->id],
                'send_via_api' => true,
            ])
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'mode' => 'api',
                'sent_count' => 1,
                'failed_count' => 0,
            ]);

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'wa-gateway.example.com/bulk-send')
                && $request['phone'] === '8801911223344'
                && str_contains($request['message'], 'Official Order Invoice')
                && str_contains($request['message'], '#MH-API01');
        });
    }
}
