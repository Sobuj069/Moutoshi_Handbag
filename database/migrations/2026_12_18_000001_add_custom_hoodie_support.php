<?php

use App\Services\BarcodeService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'is_customizable')) {
            Schema::table('products', function (Blueprint $table) {
                $table->boolean('is_customizable')->default(false)->after('is_new');
            });
        }

        if (! Schema::hasColumn('order_items', 'custom_text')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->string('custom_text', 120)->nullable()->after('variant_name');
                $table->text('customization_json')->nullable()->after('custom_text');
            });
        }

        // Ensure the Custom Hoodies category exists
        $now = now();
        $hoodieCategory = DB::table('categories')->where('slug', 'hoodies')->first();
        if (! $hoodieCategory) {
            $categoryId = DB::table('categories')->insertGetId([
                'name' => 'Custom Hoodies',
                'slug' => 'hoodies',
                'description' => 'Premium heavyweight cotton fleece hoodies personalized with your own name, favorite word, or signature quote in English or Bangla.',
                'image' => 'assets/images/hoodies/moutoshi-hoodie-black.jpg',
                'is_featured' => true,
                'sort_order' => 2,
                'meta_title' => 'Custom Name Hoodies Bangladesh | Design Your Own Hoodie — Moutoshi',
                'meta_description' => 'Design your own custom hoodie online in Bangladesh. Add your name or favorite word with live preview, heavyweight 350 GSM fleece & Cash on Delivery.',
                'meta_keywords' => 'custom hoodie bangladesh, custom name hoodie dhaka, personalized hoodie bd, moutoshi hoodie',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $categoryId = $hoodieCategory->id;
        }

        // Seed curated customizable hoodie products once if none exist in this category
        $existingHoodies = DB::table('products')
            ->where('category_id', $categoryId)
            ->count();

        if ($existingHoodies === 0) {
            $seedProducts = [
                [
                    'title' => 'Moutoshi Signature Custom Name Hoodie',
                    'slug' => 'moutoshi-signature-custom-name-hoodie',
                    'sku' => 'MH-HD-101',
                    'price' => 1290.00,
                    'compare_at_price' => 1650.00,
                    'stock' => 60,
                    'primary_image' => 'assets/images/hoodies/moutoshi-hoodie-black.jpg',
                    'short_description' => '350 GSM heavyweight brushed fleece pullover hoodie personalized with your custom name or favorite word. Soft inner lining, double-lined hood & durable DTF/Vinyl print.',
                    'description' => '<p>Design a hoodie that is 100% yours. Crafted from 350 GSM premium cotton-poly brushed fleece tailored for Bangladesh winter comfort. Type your name, nickname, jersey number, or favorite English/Bangla word — we custom-print it with crack-resistant high-definition print technology.</p><ul><li>350 GSM Heavyweight Soft Brushed Fleece</li><li>Unisex Regular Fit (Sizes S, M, L, XL, XXL)</li><li>Custom Front Chest, Back Large, or Left Pocket Print</li><li>Color-fast washable print — Cash on Delivery Nationwide</li></ul>',
                    'is_featured' => false,
                    'is_sale' => true,
                    'is_new' => true,
                    'is_customizable' => true,
                    'is_active' => true,
                    'variants' => [
                        ['name' => 'Jet Black', 'color_code' => '#18181b'],
                        ['name' => 'Warm Cream', 'color_code' => '#e8dfd1'],
                        ['name' => 'Charcoal Grey', 'color_code' => '#4b5057'],
                        ['name' => 'Midnight Navy', 'color_code' => '#1e2b45'],
                        ['name' => 'Forest Olive', 'color_code' => '#3f4d3b'],
                        ['name' => 'Deep Maroon', 'color_code' => '#5e1e28'],
                    ],
                ],
                [
                    'title' => 'Moutoshi Oversized Custom Word Hoodie',
                    'slug' => 'moutoshi-oversized-custom-word-hoodie',
                    'sku' => 'MH-HD-102',
                    'price' => 1450.00,
                    'compare_at_price' => 1850.00,
                    'stock' => 50,
                    'primary_image' => 'assets/images/hoodies/moutoshi-hoodie-cream.jpg',
                    'short_description' => 'Drop-shoulder streetwear oversized fleece hoodie (380 GSM) with custom back or chest typography print. Cozy boxy drape with ribbed cuffs.',
                    'description' => '<p>Elevated drop-shoulder silhouette made with ultra-plush 380 GSM combed fleece. Customize with your favorite quote, aesthetic word, or name on the chest or bold across the back.</p><ul><li>380 GSM Heavy Streetwear Fleece</li><li>Relaxed Drop-Shoulder Oversized Cut</li><li>Premium Ribbed Cuffs &amp; Kangaroo Pocket</li><li>Available in Sizes S to XXL</li></ul>',
                    'is_featured' => false,
                    'is_sale' => true,
                    'is_new' => true,
                    'is_customizable' => true,
                    'is_active' => true,
                    'variants' => [
                        ['name' => 'Warm Cream', 'color_code' => '#e8dfd1'],
                        ['name' => 'Jet Black', 'color_code' => '#18181b'],
                        ['name' => 'Charcoal Grey', 'color_code' => '#4b5057'],
                        ['name' => 'Forest Olive', 'color_code' => '#3f4d3b'],
                    ],
                ],
                [
                    'title' => 'Moutoshi Minimal Fleece Custom Hoodie',
                    'slug' => 'moutoshi-minimal-fleece-custom-hoodie',
                    'sku' => 'MH-HD-103',
                    'price' => 1190.00,
                    'compare_at_price' => 1490.00,
                    'stock' => 75,
                    'primary_image' => 'assets/images/hoodies/moutoshi-hoodie-charcoal.jpg',
                    'short_description' => 'Everyday campus & travel fleece hoodie with clean minimal custom name printing on left chest or center chest. Lightweight warmth for all-day wear.',
                    'description' => '<p>Perfect for university, hangouts, couple matching hoodies, and thoughtful personalized gifts. Customize with initials, names, or meaningful words in English or বাংলা.</p><ul><li>320 GSM Soft Breathable Fleece</li><li>Great for Couple Sets &amp; Personalized Gifting</li><li>Crisp Minimal Typography Printing</li><li>24–48 hr Dispatch Across Bangladesh</li></ul>',
                    'is_featured' => false,
                    'is_sale' => true,
                    'is_new' => true,
                    'is_customizable' => true,
                    'is_active' => true,
                    'variants' => [
                        ['name' => 'Charcoal Grey', 'color_code' => '#4b5057'],
                        ['name' => 'Jet Black', 'color_code' => '#18181b'],
                        ['name' => 'Midnight Navy', 'color_code' => '#1e2b45'],
                        ['name' => 'Deep Maroon', 'color_code' => '#5e1e28'],
                    ],
                ],
            ];

            foreach ($seedProducts as $item) {
                $variants = $item['variants'];
                unset($item['variants']);

                if (DB::table('products')->where('slug', $item['slug'])->exists()) {
                    continue;
                }

                $productId = DB::table('products')->insertGetId(array_merge($item, [
                    'category_id' => $categoryId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));

                DB::table('products')
                    ->where('id', $productId)
                    ->update(['barcode' => BarcodeService::formatProductCode((int) $productId)]);

                foreach ($variants as $v) {
                    DB::table('product_variants')->insert([
                        'product_id' => $productId,
                        'name' => $v['name'],
                        'color_code' => $v['color_code'],
                        'stock' => 25,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('order_items', 'customization_json')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->dropColumn(['custom_text', 'customization_json']);
            });
        }

        if (Schema::hasColumn('products', 'is_customizable')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('is_customizable');
            });
        }
    }
};
