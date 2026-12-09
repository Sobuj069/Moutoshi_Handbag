<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Services\FraudCheckerService;
use Database\Seeders\PatcheeDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FraudCheckerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PatcheeDataSeeder::class);
    }

    public function test_phone_normalization_and_validation_work_for_bd_numbers(): void
    {
        $service = app(FraudCheckerService::class);

        $this->assertEquals('01712345678', $service->normalizePhone('+8801712-345678'));
        $this->assertEquals('01812345678', $service->normalizePhone('০১৮১২৩৪৫৬৭৮'));
        $this->assertTrue($service->isValidBdPhone('01712345678'));
        $this->assertFalse($service->isValidBdPhone('12345'));

        $invalidReport = $service->check('12345');
        $this->assertFalse($invalidReport['success']);
        $this->assertEquals('invalid', $invalidReport['risk_level']);
    }

    public function test_local_store_history_identifies_high_risk_repeat_canceller(): void
    {
        $admin = User::where('email', 'admin@thepatchee.com')->first();

        // Seed 3 cancelled/returned orders for this phone
        foreach (['MH-FC1', 'MH-FC2', 'MH-FC3'] as $num) {
            Order::create([
                'order_number' => $num,
                'customer_name' => 'Test Canceller',
                'customer_phone' => '+8801799887766',
                'delivery_address' => 'Mirpur 10, Dhaka',
                'city_zone' => 'inside_dhaka',
                'delivery_charge' => 80,
                'subtotal' => 850,
                'total' => 930,
                'payment_method' => 'cash_on_delivery',
                'order_status' => 'cancelled',
            ]);
        }

        $resp = $this->actingAs($admin)->postJson('/admin/orders/fraud-check', [
            'phone' => '01799887766',
            'fresh' => true,
        ]);

        $resp->assertStatus(200);
        $resp->assertJson([
            'success' => true,
            'phone' => '01799887766',
            'risk_level' => 'high',
        ]);
        $this->assertEquals(3, $resp->json('local.cancelled_or_returned'));
    }

    public function test_bdcourier_api_integration_combines_cross_courier_stats(): void
    {
        $admin = User::where('email', 'admin@thepatchee.com')->first();
        Setting::set('bdcourier_api_key', 'mock_bdcourier_token');

        Http::fake([
            'https://api.bdcourier.com/courier-check' => Http::response([
                'status' => 'success',
                'phone' => '01711223344',
                'success_ratio' => 92.5,
                'risk_level' => 'safe',
                'courierData' => [
                    'pathao' => ['total_parcel' => 10, 'success_parcel' => 10, 'cancelled_parcel' => 0, 'success_ratio' => 100],
                    'steadfast' => ['total_parcel' => 10, 'success_parcel' => 8, 'cancelled_parcel' => 2, 'success_ratio' => 80],
                    'summary' => ['total_parcel' => 20, 'success_parcel' => 18, 'cancelled_parcel' => 2, 'success_ratio' => 90],
                ],
            ], 200),
        ]);

        $resp = $this->actingAs($admin)->postJson('/admin/settings/test-fraud-checker', [
            'bdcourier_api_key' => 'mock_bdcourier_token',
            'phone' => '01711223344',
        ]);

        $resp->assertStatus(200);
        $resp->assertJson([
            'success' => true,
            'risk_level' => 'safe',
        ]);
        $this->assertTrue($resp->json('courier_api.success'));
        $this->assertCount(2, $resp->json('courier_api.couriers'));
        $this->assertEquals(20, $resp->json('courier_api.total_parcels'));
    }

    public function test_order_detail_page_displays_fraud_checker_panel(): void
    {
        $admin = User::where('email', 'admin@thepatchee.com')->first();
        $order = Order::first();

        $response = $this->actingAs($admin)->get("/admin/orders/{$order->id}");
        $response->assertStatus(200);
        $response->assertSee('FRAUD CHECKER');
        $response->assertSee('Edit Items / Price');
        $response->assertSee('Edit Info');
    }

    public function test_direct_pathao_and_steadfast_fraud_check_apis_combine_cleanly(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();

        Http::fake([
            'https://merchant.pathao.com/api/v1/login' => Http::response([
                'access_token' => 'pathao_portal_jwt_token',
            ], 200),
            'https://merchant.pathao.com/api/v1/user/success' => Http::response([
                'data' => [
                    'customer' => [
                        'total_delivery' => 12,
                        'successful_delivery' => 11,
                        'cancelled_delivery' => 1,
                        'customer_rating' => 'excellent_customer',
                    ],
                ],
            ], 200),
            'https://portal.packzy.com/api/v1/fraud_check/01712345678' => Http::response([
                'total_parcels' => 10,
                'total_delivered' => 2,
                'total_cancelled' => 8,
            ], 200),
        ]);

        $resp = $this->actingAs($admin)->postJson('/admin/settings/test-fraud-checker', [
            'pathao_client_email' => 'merchant@moutoshihandbag.shop',
            'pathao_client_password' => 'secret_pass',
            'pathao_fraud_check_enabled' => true,
            'steadfast_api_key' => 'sf_api_key_123',
            'steadfast_secret_key' => 'sf_secret_key_456',
            'phone' => '01712345678',
        ]);

        $resp->assertStatus(200)
            ->assertJson([
                'success' => true,
                'phone' => '01712345678',
                'risk_level' => 'high',
            ]);

        $this->assertTrue($resp->json('courier_api.success'));
        $this->assertTrue($resp->json('api_saved'));
        $this->assertCount(2, $resp->json('courier_api.couriers'));
        $this->assertSame('Pathao', $resp->json('courier_api.couriers.0.name'));
        $this->assertSame('Steadfast', $resp->json('courier_api.couriers.1.name'));
        $this->assertSame(11, $resp->json('courier_api.couriers.0.delivered'));
        $this->assertSame(8, $resp->json('courier_api.couriers.1.cancelled'));
        $this->assertSame('sf_api_key_123', Setting::get('steadfast_api_key'));
        $this->assertSame('sf_secret_key_456', Setting::get('steadfast_secret_key'));
    }
}
