<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\WhatsAppNotificationService;
use Database\Seeders\PatcheeDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrintDesignStudioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PatcheeDataSeeder::class);
    }

    public function test_admin_can_customize_invoice_and_courier_label_designs_and_apply_everywhere(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();
        $product = Product::where('is_active', true)->firstOrFail();

        $order = Order::create([
            'order_number' => 'MH-DSN101',
            'customer_name' => 'Tasnim Sultana',
            'customer_phone' => '01755667788',
            'delivery_address' => 'Banani Road 11, Dhaka',
            'city_zone' => 'inside_dhaka',
            'subtotal' => 1200,
            'delivery_charge' => 80,
            'discount' => 0,
            'total' => 1280,
            'payment_method' => 'cash_on_delivery',
            'order_status' => 'pending',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->title,
            'variant_name' => 'Black',
            'price' => 1200,
            'quantity' => 1,
            'total' => 1200,
        ]);

        // 1. Settings page exposes the A-to-Z Design Studio
        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertStatus(200)
            ->assertSee('INVOICE THEME &amp; COURIER PRINT LABEL DESIGN STUDIO', false)
            ->assertSee('printDesignStudio()', false);

        // 2. Save custom Invoice & Courier Label themes
        $this->actingAs($admin)
            ->postJson(route('admin.settings.print-design'), [
                'invoice_design' => [
                    'theme' => 'luxury',
                    'accent_color' => '#8f6c2e',
                    'surface_bg' => '#faf8f5',
                    'text_color' => '#292524',
                    'font_family' => 'serif',
                    'title_text' => 'CASH MEMO',
                    'tagline' => 'HANDCRAFTED BANGLADESH ATELIER',
                    'store_name' => 'Moutoshi Luxury Atelier',
                    'footer_note' => 'Custom VIP Exchange Guarantee Within 7 Days.',
                    'logo_height' => 56,
                    'title_size' => 22,
                    'body_size' => 14,
                    'padding_px' => 36,
                    'barcode_height' => 40,
                    'barcode_width' => 1.6,
                    'border_style' => 'dashed',
                    'show_logo' => true,
                    'show_tagline' => true,
                    'show_barcode' => true,
                    'show_store_info' => true,
                    'show_payment' => true,
                    'show_notes' => true,
                    'show_footer' => true,
                ],
                'label_design' => [
                    'theme' => 'pathao',
                    'width_in' => 4.2,
                    'padding_px' => 14,
                    'gap_px' => 9,
                    'font_family' => 'modern',
                    'accent_color' => '#991b1b',
                    'cod_bg_color' => '#991b1b',
                    'cod_text_color' => '#ffffff',
                    'border_style' => 'double',
                    'header_size' => 16,
                    'customer_size' => 15,
                    'body_size' => 12,
                    'barcode_height' => 42,
                    'barcode_width' => 1.7,
                    'hotline_prefix' => 'CALL US:',
                    'ship_to_label' => 'DELIVER TO PARCEL',
                    'cod_label' => 'CASH TO COLLECT',
                    'footer_note' => 'Fragile Leather Bag - Handle With Care',
                    'show_logo' => true,
                    'show_zone_pill' => true,
                    'show_consignment' => true,
                    'show_items' => true,
                    'show_cod_box' => true,
                    'show_barcode' => true,
                    'show_notes' => true,
                    'show_footer' => true,
                ],
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        // 3. Single Print Invoice reflects custom theme
        $this->actingAs($admin)
            ->get(route('admin.orders.invoice', $order->id))
            ->assertStatus(200)
            ->assertSee('CASH MEMO')
            ->assertSee('Moutoshi Luxury Atelier')
            ->assertSee('HANDCRAFTED BANGLADESH ATELIER')
            ->assertSee('Custom VIP Exchange Guarantee Within 7 Days.')
            ->assertSee('#8f6c2e')
            ->assertSee('#faf8f5');

        // 4. WhatsApp PNG invoice renders valid PNG binary cleanly with custom theme
        $pngPath = parse_url(app(WhatsAppNotificationService::class)->invoiceImageUrl($order), PHP_URL_PATH);
        $pngRes = $this->get($pngPath);
        $pngRes->assertStatus(200)->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $pngRes->getContent());

        // 5. Bulk Courier Label reflects custom label theme
        $this->actingAs($admin)
            ->get(route('admin.orders.bulk-labels', ['ids' => $order->id, 'layout' => 'thermal']))
            ->assertStatus(200)
            ->assertSee('width: 4.2in;', false)
            ->assertSee('#991b1b')
            ->assertSee('DELIVER TO PARCEL')
            ->assertSee('CASH TO COLLECT')
            ->assertSee('Fragile Leather Bag - Handle With Care')
            ->assertSee('3px double #991b1b', false);
    }
}
