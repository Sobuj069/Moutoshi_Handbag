<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FacebookSyncLog;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\FacebookPageSyncService;
use App\Services\ProductAiImportService;
use Database\Seeders\PatcheeDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class FacebookSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PatcheeDataSeeder::class);

        Setting::set('fb_sync_enabled', '1');
        Setting::set('fb_app_id', '2115193625848507');
        Setting::set('fb_app_secret', 'test_app_secret_123');
        Setting::set('fb_page_id', '316458661552447');
        Setting::set('fb_page_access_token', 'test_page_token_xyz');
        Setting::set('fb_webhook_verify_token', 'verify_token_abc');
        Setting::set('fb_filter_mode', 'product_only');
        Setting::set('fb_default_status', 'active');
    }

    public function test_facebook_webhook_verification_succeeds_with_valid_token(): void
    {
        $response = $this->get('/webhooks/facebook?hub_mode=subscribe&hub_verify_token=verify_token_abc&hub_challenge=CHALLENGE_999');
        $response->assertStatus(200);
        $response->assertSeeText('CHALLENGE_999');

        $invalid = $this->get('/webhooks/facebook?hub_mode=subscribe&hub_verify_token=wrong_token&hub_challenge=CHALLENGE_999');
        $invalid->assertStatus(403);
    }

    public function test_facebook_webhook_rejects_invalid_signature_and_accepts_valid_event(): void
    {
        $payload = json_encode([
            'object' => 'page',
            'entry' => [
                [
                    'id' => '316458661552447',
                    'changes' => [
                        [
                            'field' => 'feed',
                            'value' => [
                                'item' => 'photo',
                                'verb' => 'add',
                                'post_id' => '316458661552447_999000111',
                                'published' => 1,
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        // Reject missing/bad signature
        $badResp = $this->call('POST', '/webhooks/facebook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256=invalid',
        ], $payload);
        $badResp->assertStatus(403);

        // Mock sync service when signature is valid
        $mockService = Mockery::mock(FacebookPageSyncService::class)->makePartial();
        $mockService->shouldReceive('syncSinglePostById')
            ->once()
            ->with('316458661552447_999000111')
            ->andReturn(['status' => 'imported', 'fb_post_id' => '316458661552447_999000111']);
        $this->app->instance(FacebookPageSyncService::class, $mockService);

        $validSig = 'sha256=' . hash_hmac('sha256', $payload, 'test_app_secret_123');
        $okResp = $this->call('POST', '/webhooks/facebook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $validSig,
        ], $payload);

        $okResp->assertStatus(200);
        $okResp->assertJson(['status' => 'ok']);
    }

    public function test_facebook_sync_imports_bag_post_with_high_res_images_and_skips_non_product(): void
    {
        $category = Category::first();

        Http::fake([
            'https://graph.facebook.com/v21.0/316458661552447/published_posts*' => Http::response([
                'data' => [
                    [
                        'id' => '316458661552447_BAG001',
                        'message' => 'প্রিমিয়াম ক্যানভাস টোট ব্যাগ। কালার - ব্ল্যাক, হোয়াইট। প্রাইস ৮৯০ টাকা।',
                        'created_time' => '2026-11-21T05:35:19+0000',
                        'permalink_url' => 'https://www.facebook.com/316458661552447/posts/BAG001',
                        'attachments' => [
                            'data' => [
                                [
                                    'media_type' => 'album',
                                    'subattachments' => [
                                        'data' => [
                                            [
                                                'type' => 'photo',
                                                'target' => ['id' => 'PHOTO_1'],
                                                'media' => ['image' => ['src' => 'https://cdn.example.com/thumb1.jpg']],
                                            ],
                                            [
                                                'type' => 'photo',
                                                'target' => ['id' => 'PHOTO_2'],
                                                'media' => ['image' => ['src' => 'https://cdn.example.com/thumb2.jpg']],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id' => '316458661552447_FLOWER002',
                        'message' => 'এটা কোন গাছের ফুল, কে বলতে পারবে?',
                        'created_time' => '2026-11-15T09:28:59+0000',
                        'permalink_url' => 'https://www.facebook.com/316458661552447/posts/FLOWER002',
                        'attachments' => [
                            'data' => [
                                [
                                    'media_type' => 'photo',
                                    'target' => ['id' => 'PHOTO_FLOWER'],
                                    'media' => ['image' => ['src' => 'https://cdn.example.com/flower.jpg']],
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
            'https://graph.facebook.com/v21.0/PHOTO_1*' => Http::response([
                'images' => [
                    ['width' => 1542, 'height' => 2048, 'source' => 'https://cdn.example.com/hq_bag_1.jpg'],
                    ['width' => 720, 'height' => 956, 'source' => 'https://cdn.example.com/md_bag_1.jpg'],
                ],
            ], 200),
            'https://graph.facebook.com/v21.0/PHOTO_2*' => Http::response([
                'images' => [
                    ['width' => 1542, 'height' => 2048, 'source' => 'https://cdn.example.com/hq_bag_2.jpg'],
                ],
            ], 200),
            'https://graph.facebook.com/v21.0/PHOTO_FLOWER*' => Http::response([
                'images' => [
                    ['width' => 1080, 'height' => 1080, 'source' => 'https://cdn.example.com/hq_flower.jpg'],
                ],
            ], 200),
        ]);

        // Mock ProductAiImportService so we don't hit external network for Gemini or image binaries
        $mockAi = Mockery::mock(ProductAiImportService::class);
        $mockAi->shouldReceive('callGeminiJson')
            ->twice()
            ->andReturnUsing(function (string $prompt) use ($category) {
                if (str_contains($prompt, 'ফুল')) {
                    return [
                        'is_product' => false,
                        'skip_reason' => 'Flower/nature post, not a handbag product.',
                    ];
                }

                return [
                    'is_product' => true,
                    'skip_reason' => '',
                    'title' => 'Moutoshi Premium Canvas Tote Bag',
                    'category_id' => $category->id,
                    'category_name' => $category->name,
                    'price' => 890,
                    'compare_at_price' => 1250,
                    'variants' => 'Black, White',
                    'short_description' => 'Handcrafted premium canvas tote bag with spacious pockets.',
                    'description' => '<p>Premium washable canvas fabric tote bag.</p>',
                ];
            });

        $mockAi->shouldReceive('downloadHighQualityImages')
            ->once()
            ->with(Mockery::on(function ($urls) {
                return in_array('https://cdn.example.com/hq_bag_1.jpg', $urls, true)
                    && in_array('https://cdn.example.com/hq_bag_2.jpg', $urls, true);
            }))
            ->andReturn([
                [
                    'path' => 'products/fb_hq_1.jpg',
                    'url' => '/storage/products/fb_hq_1.jpg',
                    'width' => 1542,
                    'height' => 2048,
                    'mime' => 'image/jpeg',
                    'bytes' => 250000,
                ],
                [
                    'path' => 'products/fb_hq_2.jpg',
                    'url' => '/storage/products/fb_hq_2.jpg',
                    'width' => 1542,
                    'height' => 2048,
                    'mime' => 'image/jpeg',
                    'bytes' => 240000,
                ],
            ]);

        $this->app->instance(ProductAiImportService::class, $mockAi);

        $fbService = app(FacebookPageSyncService::class);
        $result = $fbService->syncRecentPosts(5);

        $this->assertTrue($result['success'], json_encode($result));
        $this->assertEquals(1, $result['imported'], json_encode($result, JSON_UNESCAPED_UNICODE));
        $this->assertEquals(1, $result['skipped'], json_encode($result, JSON_UNESCAPED_UNICODE));

        $product = Product::where('fb_post_id', '316458661552447_BAG001')->first();
        $this->assertNotNull($product);
        $this->assertEquals('Moutoshi Premium Canvas Tote Bag', $product->title);
        $this->assertEquals(890, (float) $product->price);
        $this->assertTrue($product->is_active);
        $this->assertEquals('products/fb_hq_1.jpg', $product->primary_image);
        $this->assertCount(1, $product->images);
        $this->assertCount(2, $product->variants);

        $this->assertDatabaseHas('facebook_sync_logs', [
            'fb_post_id' => '316458661552447_FLOWER002',
            'status' => 'skipped',
        ]);

        // Second sync run must deduplicate without duplicating products
        $secondResult = $fbService->syncRecentPosts(5);
        $this->assertEquals(0, $secondResult['imported']);
        $this->assertEquals(2, $secondResult['already_synced']);
        $this->assertEquals(1, Product::where('fb_post_id', '316458661552447_BAG001')->count());
    }

    public function test_admin_can_trigger_facebook_sync_and_test_connection(): void
    {
        $admin = User::where('email', 'admin@thepatchee.com')->first();

        Http::fake([
            'https://graph.facebook.com/v21.0/316458661552447?*' => Http::response([
                'id' => '316458661552447',
                'name' => 'Moutoshi Handbag',
            ], 200),
            'https://graph.facebook.com/v21.0/debug_token*' => Http::response([
                'data' => ['expires_at' => 0, 'is_valid' => true],
            ], 200),
        ]);

        $testResp = $this->actingAs($admin)->postJson('/admin/settings/test-facebook', [
            'fb_app_id' => '2115193625848507',
            'fb_app_secret' => 'test_app_secret_123',
            'fb_page_id' => '316458661552447',
            'fb_page_access_token' => 'test_page_token_xyz',
        ]);

        $testResp->assertStatus(200);
        $testResp->assertJson([
            'success' => true,
            'page_id' => '316458661552447',
            'token_expiry' => 'Never Expires (Permanent Page Token)',
        ]);
    }

    public function test_facebook_sync_respects_draft_visibility_setting(): void
    {
        $admin = User::where('email', 'admin@thepatchee.com')->first();
        $category = Category::first();

        Http::fake([
            'https://graph.facebook.com/v21.0/316458661552447/published_posts*' => Http::response([
                'data' => [
                    [
                        'id' => '316458661552447_DRAFT001',
                        'message' => 'নতুন ক্যানভাস ব্যাগ আসছে! প্রাইস ৯৫০ টাকা।',
                        'created_time' => '2026-12-01T10:00:00+0000',
                        'permalink_url' => 'https://www.facebook.com/316458661552447/posts/DRAFT001',
                        'attachments' => [
                            'data' => [
                                [
                                    'media_type' => 'photo',
                                    'target' => ['id' => 'PHOTO_DRAFT_1'],
                                    'media' => ['image' => ['src' => 'https://cdn.example.com/draft1.jpg']],
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
            'https://graph.facebook.com/v21.0/PHOTO_DRAFT_1*' => Http::response([
                'images' => [
                    ['width' => 1200, 'height' => 1500, 'source' => 'https://cdn.example.com/hq_draft_1.jpg'],
                ],
            ], 200),
        ]);

        $mockAi = Mockery::mock(ProductAiImportService::class);
        $mockAi->shouldReceive('callGeminiJson')->once()->andReturn([
            'is_product' => true,
            'skip_reason' => '',
            'title' => 'Moutoshi Draft Review Bag',
            'category_id' => $category->id,
            'category_name' => $category->name,
            'price' => 950,
            'compare_at_price' => 1300,
            'variants' => 'Black',
            'short_description' => 'Draft test bag.',
            'description' => 'Draft test bag description.',
        ]);
        $mockAi->shouldReceive('downloadHighQualityImages')->once()->andReturn([
            [
                'path' => 'products/fb_draft_1.jpg',
                'url' => '/storage/products/fb_draft_1.jpg',
                'width' => 1200,
                'height' => 1500,
                'mime' => 'image/jpeg',
                'bytes' => 180000,
            ],
        ]);
        $this->app->instance(ProductAiImportService::class, $mockAi);

        $resp = $this->actingAs($admin)->postJson('/admin/products/facebook-sync', [
            'limit' => 5,
            'fb_default_status' => 'draft',
            'fb_filter_mode' => 'product_only',
        ]);

        $resp->assertStatus(200);
        $resp->assertJson(['success' => true, 'imported' => 1]);

        $product = Product::where('fb_post_id', '316458661552447_DRAFT001')->first();
        $this->assertNotNull($product);
        $this->assertFalse($product->is_active);
        $this->assertEquals('draft', Setting::get('fb_default_status'));
    }

    public function test_switching_to_all_posts_imports_previously_skipped_posts(): void
    {
        $category = Category::first();

        FacebookSyncLog::create([
            'fb_post_id' => '316458661552447_FLOWER002',
            'status' => 'skipped',
            'fb_permalink' => 'https://www.facebook.com/316458661552447/posts/FLOWER002',
            'caption_excerpt' => 'এটা কোন গাছের ফুল',
            'reason' => 'Non-product post skipped.',
            'posted_at' => now(),
        ]);

        Http::fake([
            'https://graph.facebook.com/v21.0/316458661552447/published_posts*' => Http::response([
                'data' => [
                    [
                        'id' => '316458661552447_FLOWER002',
                        'message' => 'এটা কোন গাছের ফুল',
                        'created_time' => '2026-11-15T09:28:59+0000',
                        'permalink_url' => 'https://www.facebook.com/316458661552447/posts/FLOWER002',
                        'attachments' => [
                            'data' => [
                                [
                                    'media_type' => 'photo',
                                    'target' => ['id' => 'PHOTO_FLOWER'],
                                    'media' => ['image' => ['src' => 'https://cdn.example.com/flower.jpg']],
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
            'https://graph.facebook.com/v21.0/PHOTO_FLOWER*' => Http::response([
                'images' => [
                    ['width' => 1080, 'height' => 1080, 'source' => 'https://cdn.example.com/hq_flower.jpg'],
                ],
            ], 200),
        ]);

        $mockAi = Mockery::mock(ProductAiImportService::class);
        $mockAi->shouldReceive('callGeminiJson')->once()->andReturn([
            'is_product' => false,
            'skip_reason' => 'Flower post.',
            'title' => 'Moutoshi Floral Canvas Edition',
            'category_id' => $category->id,
            'category_name' => $category->name,
            'price' => 850,
            'compare_at_price' => 1190,
            'variants' => 'White',
            'short_description' => 'Floral edition.',
            'description' => 'Floral edition description.',
        ]);
        $mockAi->shouldReceive('downloadHighQualityImages')->once()->andReturn([
            [
                'path' => 'products/fb_flower_1.jpg',
                'url' => '/storage/products/fb_flower_1.jpg',
                'width' => 1080,
                'height' => 1080,
                'mime' => 'image/jpeg',
                'bytes' => 120000,
            ],
        ]);
        $this->app->instance(ProductAiImportService::class, $mockAi);

        Setting::set('fb_filter_mode', 'all_posts');
        Setting::set('fb_default_status', 'draft');

        $fbService = app(FacebookPageSyncService::class);
        $result = $fbService->syncRecentPosts(5);

        $this->assertTrue($result['success']);
        $this->assertEquals(1, $result['imported']);
        $this->assertDatabaseHas('products', [
            'fb_post_id' => '316458661552447_FLOWER002',
            'is_active' => 0,
        ]);
        $this->assertDatabaseHas('facebook_sync_logs', [
            'fb_post_id' => '316458661552447_FLOWER002',
            'status' => 'imported',
        ]);
    }
}
