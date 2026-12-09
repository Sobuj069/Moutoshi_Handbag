<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use App\Services\BarcodeService;
use Database\Seeders\PatcheeDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarcodeSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PatcheeDataSeeder::class);
    }

    public function test_code_128b_service_renders_valid_svg_barcodes(): void
    {
        $service = app(BarcodeService::class);

        $symbols = $service->encodeCode128B('MH-F16281');
        $this->assertSame(104, $symbols[0]); // Start B
        $this->assertSame(106, end($symbols)); // Stop
        $this->assertCount(12, $symbols); // Start B + 9 chars + Checksum + Stop

        $svg = $service->renderSvg('MH-F16281', 34, 1.5, false);
        $this->assertStringStartsWith('<svg ', $svg);
        $this->assertStringContainsString('aria-label="Barcode MH-F16281"', $svg);
        $this->assertStringContainsString('<rect ', $svg);
    }

    public function test_products_automatically_receive_unique_barcodes_and_show_in_product_list(): void
    {
        $category = Category::firstOrFail();

        $created = Product::create([
            'category_id' => $category->id,
            'title' => 'Moutoshi Auto Barcode Tote',
            'slug' => 'moutoshi-auto-barcode-tote',
            'sku' => 'MH-AUTO-99',
            'price' => 950,
            'stock' => 25,
            'is_active' => true,
        ]);

        $this->assertNotEmpty($created->barcode);
        $this->assertSame(BarcodeService::formatProductCode($created->id), $created->barcode);

        $admin = User::where('is_admin', true)->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertStatus(200)
            ->assertSee($created->barcode)
            ->assertSee('Print Barcodes')
            ->assertSee('aria-label="Barcode '.$created->barcode.'"', false);
    }

    public function test_packing_labels_are_compact_and_encode_only_invoice_id_barcode(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();
        $product = Product::where('is_active', true)->firstOrFail();

        $order = Order::create([
            'order_number' => 'MH-SCAN88',
            'customer_name' => 'Johirul Islam Sobuj',
            'customer_phone' => '01575424059',
            'delivery_address' => 'Savar, Baipal, Dhaka',
            'city_zone' => 'inside_dhaka',
            'subtotal' => 750,
            'delivery_charge' => 80,
            'discount' => 0,
            'total' => 830,
            'payment_method' => 'cash_on_delivery',
            'order_status' => 'pending',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->title,
            'variant_name' => 'Black',
            'price' => 750,
            'quantity' => 1,
            'total' => 750,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.bulk-labels', ['ids' => $order->id, 'layout' => 'thermal']))
            ->assertStatus(200)
            ->assertSee('height: auto;', false)
            ->assertDontSee('min-height: 5.85in;', false)
            ->assertSee('aria-label="Barcode MH-SCAN88"', false)
            ->assertSee('SCAN FOR ID ONLY');

        $this->actingAs($admin)
            ->get(route('admin.orders.invoice', $order->id))
            ->assertStatus(200)
            ->assertSee('aria-label="Barcode MH-SCAN88"', false);
    }

    public function test_product_barcode_print_sheet_supports_thermal_a4_and_copies(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();
        $product = Product::where('is_active', true)->firstOrFail();

        $thermal = $this->actingAs($admin)
            ->get(route('admin.products.barcodes', [
                'ids' => $product->id,
                'layout' => 'thermal',
                'copies' => 3,
            ]));

        $thermal->assertStatus(200)
            ->assertSee($product->resolved_barcode)
            ->assertSee('3 Label(s)');

        $this->actingAs($admin)
            ->get(route('admin.products.barcodes', [
                'ids' => $product->id,
                'layout' => 'a4',
                'copies' => 2,
            ]))
            ->assertStatus(200)
            ->assertSee('a4-sheet')
            ->assertSee($product->resolved_barcode);
    }

    public function test_barcode_wise_search_works_across_products_orders_reviews_storefront_and_global_lookup(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();
        $category = Category::firstOrFail();

        $product = Product::create([
            'category_id' => $category->id,
            'title' => 'Unique Emerald Velvet Clutch',
            'slug' => 'unique-emerald-velvet-clutch',
            'sku' => 'MH-CLU-777',
            'barcode' => '8801999888',
            'price' => 1450,
            'stock' => 10,
            'is_active' => true,
        ]);

        $order = Order::create([
            'order_number' => 'MH-Z99441',
            'customer_name' => 'Farhana Kabir',
            'customer_phone' => '01799001122',
            'delivery_address' => 'Banani, Dhaka',
            'city_zone' => 'inside_dhaka',
            'subtotal' => 1450,
            'delivery_charge' => 80,
            'discount' => 0,
            'total' => 1530,
            'payment_method' => 'cash_on_delivery',
            'order_status' => 'pending',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->title,
            'price' => 1450,
            'quantity' => 1,
            'total' => 1450,
        ]);

        ProductReview::create([
            'product_id' => $product->id,
            'reviewer_name' => 'Lamia Chowdhury',
            'reviewer_email' => 'lamia@example.com',
            'rating' => 5,
            'comment' => 'Loved the emerald clutch quality!',
            'is_approved' => true,
        ]);

        // 1. Storefront search by barcode
        $this->get(route('shop.search', ['q' => '8801999888']))
            ->assertStatus(200)
            ->assertSee('Unique Emerald Velvet Clutch');

        // 2. Admin Products search by barcode
        $this->actingAs($admin)
            ->get(route('admin.products.index', ['q' => '8801999888']))
            ->assertStatus(200)
            ->assertSee('Unique Emerald Velvet Clutch');

        // 3. Admin Orders search by Invoice barcode AND by Product barcode
        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['q' => 'MH-Z99441']))
            ->assertStatus(200)
            ->assertSee('Farhana Kabir');

        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['q' => '8801999888']))
            ->assertStatus(200)
            ->assertSee('MH-Z99441');

        // 4. Admin Reviews search by Product barcode
        $this->actingAs($admin)
            ->get(route('admin.reviews.index', ['status' => 'all', 'q' => '8801999888']))
            ->assertStatus(200)
            ->assertSee('Lamia Chowdhury');

        // 5. Global Admin Header Barcode Lookup jumps directly to Order or Product
        $this->actingAs($admin)
            ->get(route('admin.barcode.lookup', ['code' => 'MH-Z99441']))
            ->assertRedirect(route('admin.orders.show', $order->id));

        $this->actingAs($admin)
            ->get(route('admin.barcode.lookup', ['code' => '8801999888']))
            ->assertRedirect(route('admin.products.edit', $product->id));
    }

    public function test_admin_can_edit_product_barcode_inline_preview_svg_and_customize_barcode_settings(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();
        $products = Product::take(2)->get();
        $first = $products[0];
        $second = $products[1];

        // 1. Live barcode SVG preview endpoint
        $this->actingAs($admin)
            ->getJson(route('admin.products.barcode-preview', ['code' => 'MHB-CUSTOM-01']))
            ->assertStatus(200)
            ->assertJson(['code' => 'MHB-CUSTOM-01'])
            ->assertSee('<svg ', false);

        // 2. Inline barcode update saves custom barcode cleanly
        $this->actingAs($admin)
            ->patchJson(route('admin.products.update-barcode', $first->id), [
                'barcode' => 'MHB-CUSTOM-01',
            ])
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'barcode' => 'MHB-CUSTOM-01',
            ]);

        $this->assertSame('MHB-CUSTOM-01', $first->fresh()->barcode);

        // 3. Duplicate barcode on another product is rejected cleanly (422)
        $this->actingAs($admin)
            ->patchJson(route('admin.products.update-barcode', $second->id), [
                'barcode' => 'MHB-CUSTOM-01',
            ])
            ->assertStatus(422);

        // 4. Global barcode format settings (custom prefix + sticker brand header)
        $this->actingAs($admin)
            ->post(route('admin.products.barcode-settings'), [
                'barcode_prefix' => 'MOUTO-',
                'barcode_brand_label' => 'MOUTOSHI LUXURY BAGS',
                'apply_to_existing' => true,
            ])
            ->assertRedirect();

        $this->assertSame('MOUTO-'.str_pad((string) $first->id, 6, '0', STR_PAD_LEFT), $first->fresh()->barcode);

        // 5. Barcode sticker print screen reflects custom brand, custom_code, and custom_title overrides
        $this->actingAs($admin)
            ->get(route('admin.products.barcodes', [
                'ids' => $first->id,
                'brand' => 'MOUTOSHI LUXURY BAGS',
                'custom_code' => 'VIP-BAG-999',
                'custom_title' => 'Signature Eid Tote',
            ]))
            ->assertStatus(200)
            ->assertSee('MOUTOSHI LUXURY BAGS')
            ->assertSee('VIP-BAG-999')
            ->assertSee('Signature Eid Tote');

        // 6. Full A-to-Z visual design settings persist & apply on sticker print page
        $this->actingAs($admin)
            ->patchJson(route('admin.products.update-barcode', $first->id), [
                'barcode' => 'VIP-DESIGN-01',
                'design' => [
                    'width_mm' => 60,
                    'height_mm' => 40,
                    'bar_height' => 44,
                    'bar_width' => 1.75,
                    'padding_mm' => 5,
                    'font_family' => 'serif',
                    'brand_text' => 'MOUTOSHI ATELIER',
                    'brand_size' => 11,
                    'title_size' => 13,
                    'code_size' => 14,
                    'code_spacing' => 2.5,
                    'border_style' => 'dashed',
                    'text_align' => 'left',
                    'show_brand' => true,
                    'show_title' => true,
                    'show_code' => true,
                    'show_sku' => false,
                    'show_price' => true,
                ],
            ])
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'barcode' => 'VIP-DESIGN-01',
                'design' => [
                    'width_mm' => 60,
                    'height_mm' => 40,
                    'font_family' => 'serif',
                    'border_style' => 'dashed',
                    'text_align' => 'left',
                ],
            ]);

        $this->actingAs($admin)
            ->get(route('admin.products.barcodes', ['ids' => $first->id]))
            ->assertStatus(200)
            ->assertSee('MOUTOSHI ATELIER')
            ->assertSee('VIP-DESIGN-01')
            ->assertSee('width: 60mm;', false)
            ->assertSee('1px dashed #6b7280', false);
    }
}
