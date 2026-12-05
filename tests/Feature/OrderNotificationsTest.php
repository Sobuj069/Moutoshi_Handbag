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
            ->assertSee('WhatsApp Customer');
    }
}
