<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AnalyticsController as AdminAnalyticsController;
use App\Http\Controllers\Admin\BannerController as AdminBannerController;
use App\Http\Controllers\Admin\BlocklistController as AdminBlocklistController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\SeoController as AdminSeoController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HoodieController;
use App\Http\Controllers\InvoiceImageController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Webhook\FacebookWebhookController;
use App\Models\Product;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Storefront Routes
|--------------------------------------------------------------------------
*/

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('seo.sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('seo.robots');
Route::get('/invoice/{orderNumber}/{signature}.png', [InvoiceImageController::class, 'show'])->name('invoice.image');

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/custom-hoodies', [HoodieController::class, 'index'])->name('hoodies.studio');
Route::get('/hoodies', [HoodieController::class, 'index'])->name('hoodies.index');

// Catalog & Collections (covers all category handles)
Route::get('/collections/{categorySlug?}', [ShopController::class, 'index'])->name('shop.index');
Route::get('/search', [ShopController::class, 'index'])->name('shop.search');

// Single Product & Reviews
Route::get('/products/{slug}', [ProductController::class, 'show'])->name('product.show');
Route::post('/products/{slug}/reviews', [ReviewController::class, 'store'])->name('product.reviews.store');

// Cart Routes
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::get('/cart/data', [CartController::class, 'data'])->name('cart.data');
Route::post('/cart/phone', [CartController::class, 'savePhone'])->name('cart.phone');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
Route::get('/cart/clear', [CartController::class, 'clear'])->name('cart.clear');

// Checkout Routes
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout/apply-coupon', [CheckoutController::class, 'applyCoupon'])->name('checkout.apply-coupon');
Route::post('/checkout/order', [CheckoutController::class, 'process'])->name('checkout.process');
Route::post('/quick-checkout', [CheckoutController::class, 'quickOrder'])->name('checkout.quick');

// Lightweight First-Party Analytics Event Endpoint
Route::post('/analytics/track', function (Request $request, AnalyticsService $analytics) {
    $eventType = $request->input('event_type');
    if ($eventType === 'checkout_start') {
        $product = $request->filled('product_id')
            ? Product::find($request->integer('product_id'))
            : null;
        $cart = session()->get('cart', []);
        $subtotal = (float) collect($cart)->sum(fn ($item) => ($item['price'] ?? 0) * ($item['quantity'] ?? 1));
        $analytics->recordCheckoutStart($request, $cart, $subtotal, $product);
    }

    return response()->json(['ok' => true]);
})->name('analytics.track');

Route::post('/analytics/checkout-draft', function (Request $request, AnalyticsService $analytics) {
    $validated = $request->validate([
        'customer_name' => 'nullable|string|max:120',
        'customer_phone' => 'nullable|string|max:30',
        'customer_email' => 'nullable|string|max:150',
        'delivery_address' => 'nullable|string|max:500',
        'product_id' => 'nullable|integer',
        'quantity' => 'nullable|integer|min:1',
        'variant' => 'nullable|string|max:100',
    ]);

    if (! empty($validated['customer_phone'])) {
        session()->put('customer_phone', trim((string) $validated['customer_phone']));
    }

    $analytics->saveCheckoutDraft($request, $validated);

    return response()->json(['ok' => true]);
})->name('analytics.checkout-draft');

// Order Confirmation & Tracking
Route::get('/order-success/{orderNumber}', [OrderController::class, 'success'])->name('order.success');

// Meta / Facebook Page Real-Time Webhook
Route::get('/webhooks/facebook', [FacebookWebhookController::class, 'verify'])->name('webhooks.facebook.verify');
Route::post('/webhooks/facebook', [FacebookWebhookController::class, 'handle'])->name('webhooks.facebook.handle');
Route::get('/pages/track-my-order', [OrderController::class, 'track'])->name('order.track');
Route::get('/track-order', [OrderController::class, 'track']);

// Content Pages
Route::get('/pages/about-us', [PageController::class, 'about'])->name('page.about');
Route::get('/pages/contact', [PageController::class, 'contact'])->name('page.contact');
Route::post('/pages/contact', [PageController::class, 'contactSubmit'])->name('page.contact.submit');
Route::get('/pages/exchange-return-policy', [PageController::class, 'exchangePolicy'])->name('page.exchange-policy');
Route::get('/pages/faqs', [PageController::class, 'faqs'])->name('page.faqs');
Route::get('/pages/privacy-policy', [PageController::class, 'privacyPolicy'])->name('page.privacy-policy');
Route::get('/pages/terms-conditions', [PageController::class, 'terms'])->name('page.terms');
Route::get('/pages/b2b-queries', [PageController::class, 'b2bQueries'])->name('page.b2b');
Route::post('/pages/b2b-queries', [PageController::class, 'b2bSubmit'])->name('page.b2b.submit');
Route::get('/pages/complaint-portal', [PageController::class, 'complaintPortal'])->name('page.complaint');
Route::get('/pages/i-have-a-complaint', [PageController::class, 'complaintPortal']);
Route::post('/pages/complaint-portal', [PageController::class, 'complaintSubmit'])->name('page.complaint.submit');
Route::get('/pages/meet-our-founder-ceo', [PageController::class, 'founder'])->name('page.founder');

// Blog (News & Insights)
Route::get('/blogs/news-insights', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blogs/news-insights/{slug}', [BlogController::class, 'show'])->name('blog.show');

// Customer Authentication & Account (Gmail OTP + Password)
Route::get('/customer/login', [CustomerAuthController::class, 'showLogin'])->name('customer.login');
Route::get('/login', [CustomerAuthController::class, 'showLogin']);
Route::post('/customer/login', [CustomerAuthController::class, 'login'])->name('customer.login.submit');
Route::post('/customer/otp/send', [CustomerAuthController::class, 'sendOtp'])->name('customer.otp.send');
Route::post('/customer/otp/verify', [CustomerAuthController::class, 'verifyOtp'])->name('customer.otp.verify');
Route::post('/customer/otp/reset', [CustomerAuthController::class, 'resetOtp'])->name('customer.otp.reset');
Route::get('/customer/register', [CustomerAuthController::class, 'showRegister'])->name('customer.register');
Route::get('/register', [CustomerAuthController::class, 'showRegister']);
Route::post('/customer/register', [CustomerAuthController::class, 'register'])->name('customer.register.submit');
Route::get('/customer/account', [CustomerAuthController::class, 'account'])->name('customer.account');
Route::get('/account', [CustomerAuthController::class, 'account']);
Route::post('/customer/logout', [CustomerAuthController::class, 'logout'])->name('customer.logout');

/*
|--------------------------------------------------------------------------
| Admin Panel Routes
|--------------------------------------------------------------------------
*/

Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/barcode-lookup', [DashboardController::class, 'barcodeLookup'])->name('barcode.lookup');

    // Products
    Route::get('products/barcodes', [AdminProductController::class, 'printBarcodes'])->name('products.barcodes');
    Route::get('products/barcode-preview', [AdminProductController::class, 'barcodePreview'])->name('products.barcode-preview');
    Route::post('products/barcode-settings', [AdminProductController::class, 'saveBarcodeSettings'])->name('products.barcode-settings');
    Route::patch('products/{product}/barcode', [AdminProductController::class, 'updateBarcode'])->name('products.update-barcode');
    Route::post('products/ai-import/analyze', [AdminProductController::class, 'aiImportAnalyze'])->name('products.ai-import.analyze');
    Route::post('products/ai-import/quick-create', [AdminProductController::class, 'aiImportQuickCreate'])->name('products.ai-import.quick-create');
    Route::post('products/facebook-sync', [AdminProductController::class, 'facebookSync'])->name('products.facebook-sync');
    Route::post('products/bulk-action', [AdminProductController::class, 'bulkAction'])->name('products.bulk-action');
    Route::delete('products/gallery/{image}', [AdminProductController::class, 'deleteGalleryImage'])->name('products.gallery.destroy');
    Route::resource('products', AdminProductController::class);

    // Categories
    Route::resource('categories', AdminCategoryController::class);

    // Banners
    Route::resource('banners', AdminBannerController::class);

    // Product Reviews Moderation
    Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::post('/reviews/{review}/approve', [AdminReviewController::class, 'approve'])->name('reviews.approve');
    Route::post('/reviews/{review}/unapprove', [AdminReviewController::class, 'unapprove'])->name('reviews.unapprove');
    Route::delete('/reviews/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');

    // Web Orders & Courier Dispatch
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::post('/orders/fraud-check', [AdminOrderController::class, 'fraudCheck'])->name('orders.fraud-check');
    Route::post('/orders/bulk-whatsapp', [AdminOrderController::class, 'bulkWhatsApp'])->name('orders.bulk-whatsapp');
    Route::get('/orders/bulk-labels', [AdminOrderController::class, 'bulkLabels'])->name('orders.bulk-labels');
    Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('/orders/{order}/items', [AdminOrderController::class, 'updateItems'])->name('orders.update-items');
    Route::post('/orders/{order}/customer', [AdminOrderController::class, 'updateCustomer'])->name('orders.update-customer');
    Route::post('/orders/{order}/send-pathao', [AdminOrderController::class, 'sendToPathao'])->name('orders.send-pathao');
    Route::post('/orders/{order}/track-pathao', [AdminOrderController::class, 'trackPathao'])->name('orders.track-pathao');
    Route::post('/orders/{order}/block', [AdminBlocklistController::class, 'blockFromOrder'])->name('orders.block');
    Route::get('/orders/{order}/invoice', [AdminOrderController::class, 'invoice'])->name('orders.invoice');
    Route::get('/pathao/zones', [AdminOrderController::class, 'getPathaoZones'])->name('pathao.zones');
    Route::get('/pathao/areas', [AdminOrderController::class, 'getPathaoAreas'])->name('pathao.areas');

    // Coupons & Promo Codes
    Route::get('/coupons', [AdminCouponController::class, 'index'])->name('coupons.index');
    Route::post('/coupons', [AdminCouponController::class, 'store'])->name('coupons.store');
    Route::post('/coupons/{coupon}/toggle', [AdminCouponController::class, 'toggle'])->name('coupons.toggle');
    Route::delete('/coupons/{coupon}', [AdminCouponController::class, 'destroy'])->name('coupons.destroy');

    // Fake Order IP & Phone Blocklist
    Route::get('/blocklist', [AdminBlocklistController::class, 'index'])->name('blocklist.index');
    Route::post('/blocklist', [AdminBlocklistController::class, 'store'])->name('blocklist.store');
    Route::delete('/blocklist/{blockedCustomer}', [AdminBlocklistController::class, 'destroy'])->name('blocklist.destroy');

    // Settings
    Route::get('/settings', [AdminSettingController::class, 'index'])->name('settings.index');

    // SEO Manager
    Route::get('/seo', [AdminSeoController::class, 'index'])->name('seo.index');
    Route::post('/seo', [AdminSeoController::class, 'update'])->name('seo.update');
    Route::post('/seo/generate-missing', [AdminSeoController::class, 'generateMissing'])->name('seo.generate-missing');
    Route::post('/seo/reset-robots', [AdminSeoController::class, 'resetRobots'])->name('seo.reset-robots');

    // Traffic, SEO & Conversion Funnel Analytics
    Route::get('/analytics', [AdminAnalyticsController::class, 'index'])->name('analytics.index');
    Route::post('/analytics/cleanup', [AdminAnalyticsController::class, 'cleanup'])->name('analytics.cleanup');
    Route::post('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/sync-storage', [AdminSettingController::class, 'syncStorage'])->name('settings.sync-storage');
    Route::post('/settings/test-pathao', [AdminSettingController::class, 'testPathao'])->name('settings.test-pathao');
    Route::post('/settings/test-gemini', [AdminSettingController::class, 'testGemini'])->name('settings.test-gemini');
    Route::post('/settings/test-facebook', [AdminSettingController::class, 'testFacebook'])->name('settings.test-facebook');
    Route::post('/settings/exchange-facebook-token', [AdminSettingController::class, 'exchangeFacebookToken'])->name('settings.exchange-facebook-token');
    Route::post('/settings/test-fraud-checker', [AdminSettingController::class, 'testFraudChecker'])->name('settings.test-fraud-checker');
    Route::post('/settings/test-mail', [AdminSettingController::class, 'testMail'])->name('settings.test-mail');
    Route::post('/settings/test-sms', [AdminSettingController::class, 'testSms'])->name('settings.test-sms');
    Route::post('/settings/test-whatsapp', [AdminSettingController::class, 'testWhatsApp'])->name('settings.test-whatsapp');
    Route::post('/settings/test-meta-capi', [AdminSettingController::class, 'testMetaCapi'])->name('settings.test-meta-capi');
    Route::post('/settings/print-design', [AdminSettingController::class, 'savePrintDesign'])->name('settings.print-design');
});

/*
|--------------------------------------------------------------------------
| Storage & Media Fallback Route (cPanel & Shared Hosting Support)
|--------------------------------------------------------------------------
| Serves files from storage/app/public/ or public/uploads/ whenever
| web server symbolic links are not enabled or broken on shared hosting.
*/
Route::get('/storage/{path}', function (string $path) {
    // Sanitize path against directory traversal
    $cleanPath = str_replace(['..', "\0"], '', $path);
    $cleanPath = ltrim($cleanPath, '/');

    // 1. Check storage/app/public/
    $storageFile = storage_path('app/public/'.$cleanPath);
    if (file_exists($storageFile) && is_file($storageFile)) {
        $mime = @mime_content_type($storageFile) ?: 'application/octet-stream';

        return response()->file($storageFile, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=2592000',
        ]);
    }

    // 2. Check public/uploads/
    $uploadFile = public_path('uploads/'.$cleanPath);
    if (file_exists($uploadFile) && is_file($uploadFile)) {
        $mime = @mime_content_type($uploadFile) ?: 'application/octet-stream';

        return response()->file($uploadFile, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=2592000',
        ]);
    }

    // 3. Check public/storage/ (if physical directory)
    $publicStorageFile = public_path('storage/'.$cleanPath);
    if (file_exists($publicStorageFile) && is_file($publicStorageFile)) {
        $mime = @mime_content_type($publicStorageFile) ?: 'application/octet-stream';

        return response()->file($publicStorageFile, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=2592000',
        ]);
    }

    abort(404);
})->where('path', '.*')->name('storage.fallback');
