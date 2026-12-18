<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomHoodieTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_seeds_custom_hoodies_and_homepage_and_studio_render(): void
    {
        $category = Category::where('slug', 'hoodies')->first();
        $this->assertNotNull($category);

        $hoodies = Product::where('category_id', $category->id)->get();
        $this->assertGreaterThanOrEqual(3, $hoodies->count());
        $this->assertTrue($hoodies->first()->supports_customization);

        // Homepage renders Custom Hoodie Studio section
        $this->get('/')
            ->assertOk()
            ->assertSee('CUSTOM NAME HOODIE STUDIO')
            ->assertSee('Moutoshi Signature Custom Name Hoodie');

        // Dedicated Custom Hoodies Studio page renders cleanly
        $this->get('/custom-hoodies')
            ->assertOk()
            ->assertSee('DESIGN YOUR OWN HOODIE')
            ->assertSee('HOODIE SIZE CHART')
            ->assertSee('ADD CUSTOM HOODIE TO BAG');

        // Individual customizable hoodie product page embeds the interactive customizer
        $firstHoodie = $hoodies->first();
        $this->get('/products/'.$firstHoodie->slug)
            ->assertOk()
            ->assertSee('PERSONALIZE THIS HOODIE')
            ->assertSee('LIVE PREVIEW');
    }

    public function test_adding_two_hoodies_with_different_custom_names_creates_distinct_cart_lines_and_checkout_order(): void
    {
        $hoodie = Product::where('is_customizable', true)->firstOrFail();

        // Add first custom hoodie with name "SOBUJ"
        $res1 = $this->postJson('/cart/add', [
            'product_id' => $hoodie->id,
            'quantity' => 1,
            'customer_phone' => '01712345678',
            'custom_text' => 'SOBUJ',
            'custom_size' => 'L',
            'custom_color' => 'Jet Black',
            'custom_placement' => 'Front Chest',
            'custom_font' => 'Bold Block',
            'custom_text_color' => 'Champagne Gold',
        ]);
        $res1->assertOk()->assertJson(['success' => true, 'count' => 1]);

        // Add second custom hoodie (same product!) with different custom name "QUEEN"
        $res2 = $this->postJson('/cart/add', [
            'product_id' => $hoodie->id,
            'quantity' => 2,
            'custom_text' => 'QUEEN',
            'custom_size' => 'M',
            'custom_color' => 'Warm Cream',
            'custom_placement' => 'Back Large',
            'custom_font' => 'Street Script',
            'custom_text_color' => 'Jet Black',
        ]);
        $res2->assertOk()->assertJson(['success' => true, 'count' => 3]);
        $this->assertCount(2, $res2->json('items'));

        // Checkout page displays both custom prints
        $this->get('/checkout')
            ->assertOk()
            ->assertSee('SOBUJ')
            ->assertSee('QUEEN');

        // Place order via standard checkout
        $orderResp = $this->post('/checkout/order', [
            'customer_name' => 'Johirul Sobuj',
            'customer_phone' => '01712345678',
            'delivery_address' => 'House 12, Uttara Sector 7, Dhaka',
            'city_zone' => 'inside_dhaka',
            'division' => 'dhaka',
            'payment_method' => 'cash_on_delivery',
        ]);
        $orderResp->assertRedirect();

        $order = Order::with('items')->latest()->firstOrFail();
        $this->assertCount(2, $order->items);

        $sobujItem = $order->items->firstWhere('custom_text', 'SOBUJ');
        $queenItem = $order->items->firstWhere('custom_text', 'QUEEN');

        $this->assertNotNull($sobujItem);
        $this->assertNotNull($queenItem);
        $this->assertStringContainsString('Size: L', (string) $sobujItem->variant_name);
        $this->assertStringContainsString('SOBUJ', (string) $sobujItem->variant_name);
        $this->assertSame('Back Large', $queenItem->customization_json['placement'] ?? null);
        $this->assertSame('M', $queenItem->customization_json['size'] ?? null);

        // Admin Order Details & Print Invoice both display the exact custom hoodie print details
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order->id))
            ->assertOk()
            ->assertSee('CUSTOM PRINT:')
            ->assertSee('SOBUJ')
            ->assertSee('QUEEN');

        $this->actingAs($admin)
            ->get(route('admin.orders.invoice', $order->id))
            ->assertOk()
            ->assertSee('SOBUJ')
            ->assertSee('QUEEN');
    }

    public function test_quick_cod_checkout_persists_custom_hoodie_word_and_options(): void
    {
        $hoodie = Product::where('is_customizable', true)->firstOrFail();

        $resp = $this->post('/quick-checkout', [
            'product_id' => $hoodie->id,
            'quantity' => 1,
            'custom_text' => 'ভালোবাসা',
            'custom_size' => 'XL',
            'custom_color' => 'Deep Maroon',
            'custom_placement' => 'Left Pocket',
            'custom_font' => 'Luxury Serif',
            'custom_text_color' => 'Pure White',
            'customer_name' => 'Tanzina Akter',
            'customer_phone' => '01812345678',
            'delivery_address' => 'Dhanmondi 27, Dhaka',
            'city_zone' => 'inside_dhaka',
        ]);

        $resp->assertRedirect();

        $order = Order::with('items')->latest()->firstOrFail();
        $item = $order->items->first();
        $this->assertNotNull($item);
        $this->assertSame('ভালোবাসা', $item->custom_text);
        $this->assertStringContainsString('Size: XL', (string) $item->variant_name);
        $this->assertStringContainsString('Deep Maroon', (string) $item->variant_name);
        $this->assertSame('Left Pocket', $item->customization_json['placement'] ?? null);
    }
}
