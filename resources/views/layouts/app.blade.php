@php
    $seoConfig = $seo ?? [];
    $settings = $seoSettings ?? app(\App\Services\SeoService::class)->getSettings();
    $resolvedTitle = $seoConfig['title'] ?? trim($__env->yieldContent('title', $settings['seo_home_title']));
    $resolvedDescription = $seoConfig['description'] ?? trim($__env->yieldContent('meta_description', $settings['seo_home_description']));
    $resolvedKeywords = $seoConfig['keywords'] ?? trim($__env->yieldContent('meta_keywords', $settings['seo_home_keywords']));
    $resolvedRobots = $seoConfig['robots'] ?? trim($__env->yieldContent('meta_robots', 'index, follow'));
    $resolvedCanonical = $seoConfig['canonical'] ?? trim($__env->yieldContent('canonical', url()->current()));
    $resolvedOgType = $seoConfig['og_type'] ?? 'website';
    $resolvedOgImage = $seoConfig['og_image'] ?? app(\App\Services\SeoService::class)->absoluteAssetUrl($settings['seo_default_og_image']);
    $resolvedOgAlt = $seoConfig['og_image_alt'] ?? $resolvedTitle;
    $resolvedSchemas = $seoConfig['schemas'] ?? [];
@endphp
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $resolvedTitle }}</title>
    <meta name="description" content="{{ $resolvedDescription }}">
    @if(!empty($resolvedKeywords))
        <meta name="keywords" content="{{ $resolvedKeywords }}">
    @endif
    <meta name="robots" content="{{ $resolvedRobots }}">
    <meta name="author" content="{{ $settings['seo_organization_name'] }}">
    <meta name="geo.region" content="BD-13">
    <meta name="geo.placename" content="{{ $settings['seo_city'] }}, Bangladesh">

    <link rel="canonical" href="{{ $resolvedCanonical }}">
    <link rel="alternate" hreflang="en-bd" href="{{ $resolvedCanonical }}">
    <link rel="alternate" hreflang="x-default" href="{{ $resolvedCanonical }}">

    <!-- Search Engine Verification Tags (Managed Dynamically in Admin SEO) -->
    @if(!empty($settings['seo_google_verification']))
        <meta name="google-site-verification" content="{{ $settings['seo_google_verification'] }}">
    @endif
    @if(!empty($settings['seo_bing_verification']))
        <meta name="msvalidate.01" content="{{ $settings['seo_bing_verification'] }}">
    @endif
    @if(!empty($settings['seo_facebook_domain_verification']))
        <meta name="facebook-domain-verification" content="{{ $settings['seo_facebook_domain_verification'] }}">
    @endif

    <!-- Open Graph Meta Tags -->
    <meta property="og:locale" content="en_US">
    <meta property="og:type" content="{{ $resolvedOgType }}">
    <meta property="og:site_name" content="{{ $settings['site_name'] }}">
    <meta property="og:title" content="{{ $resolvedTitle }}">
    <meta property="og:description" content="{{ $resolvedDescription }}">
    <meta property="og:url" content="{{ $resolvedCanonical }}">
    <meta property="og:image" content="{{ $resolvedOgImage }}">
    <meta property="og:image:alt" content="{{ $resolvedOgAlt }}">

    @if(!empty($seoConfig['product_og']))
        <meta property="product:price:amount" content="{{ $seoConfig['product_og']['price_amount'] }}">
        <meta property="product:price:currency" content="{{ $seoConfig['product_og']['price_currency'] }}">
        <meta property="product:availability" content="{{ $seoConfig['product_og']['availability'] }}">
        <meta property="product:brand" content="{{ $seoConfig['product_og']['brand'] }}">
    @endif

    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $resolvedTitle }}">
    <meta name="twitter:description" content="{{ $resolvedDescription }}">
    <meta name="twitter:image" content="{{ $resolvedOgImage }}">

    <!-- Favicon (Google Search & High-DPI Square Icons) -->
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=3" sizes="48x48">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=3">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}?v=3">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('favicon-96x96.png') }}?v=3">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192x192.png') }}?v=3">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=3">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}?v=3">
    <meta name="theme-color" content="#1c1c1c">

    <!-- Google Fonts: Jost (Non-Render-Blocking Async Load) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600;700&display=swap">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600;700&display=swap" rel="stylesheet"></noscript>

    @stack('head_preload')

    <!-- Inline Initial Cart State (avoids extra /cart/data network request on first paint) -->
    @php
        $initCartItems = array_values(session('cart', []));
        $initCartSubtotal = collect($initCartItems)->sum(fn ($item) => ((float) ($item['price'] ?? 0)) * ((int) ($item['quantity'] ?? 1)));
        $initCartCount = collect($initCartItems)->sum('quantity');
        $initCustomerPhone = trim((string) session('customer_phone', auth()->check() && !auth()->user()->is_admin ? (string) auth()->user()->phone : ''));
        $initFreeThreshold = (float) \App\Models\Setting::get('free_delivery_threshold', 0);
        $initMoutoshiPayload = [
            'items' => $initCartItems,
            'count' => (int) $initCartCount,
            'subtotal' => (float) $initCartSubtotal,
            'freeShippingThreshold' => $initFreeThreshold,
            'customer_phone' => $initCustomerPhone,
        ];
    @endphp
    <script>
        window.__MOUTOSHI_INIT__ = @json($initMoutoshiPayload);
    </script>

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- JSON-LD Structured Data -->
    @foreach($resolvedSchemas as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endforeach

    @if(!empty($settings['seo_gtm_id']))
        <!-- Google Tag Manager -->
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ $settings['seo_gtm_id'] }}');</script>
    @endif

    @if(!empty($settings['seo_ga4_id']))
        <!-- Google Analytics 4 -->
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $settings['seo_ga4_id'] }}"></script>
        <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{{ $settings['seo_ga4_id'] }}');</script>
    @endif

    @if(!empty($settings['seo_fb_pixel_id']))
        <!-- Meta Pixel -->
        <script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{{ $settings['seo_fb_pixel_id'] }}');fbq('track','PageView');</script>
    @endif

    @stack('styles')
</head>
<body x-data class="bg-white text-[#1c1c1c] font-sans antialiased selection:bg-[#c9a66b] selection:text-white flex flex-col min-h-screen">
    @if(!empty($settings['seo_gtm_id']))
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $settings['seo_gtm_id'] }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    @endif
    
    <!-- Top Announcement Bar -->
    <x-announcement-bar />

    <!-- Main Navigation Header -->
    <x-header />

    <!-- Main Content Area -->
    <main class="flex-1">
        @if(session('success'))
            <div class="bg-green-50 border-b border-green-200 text-green-800 text-xs px-4 py-3 text-center font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-50 border-b border-red-200 text-red-800 text-xs px-4 py-3 text-center font-medium">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Slide-out Cart Drawer -->
    <x-cart-drawer />

    <!-- First-Time Add-to-Cart Phone Capture Modal -->
    <x-phone-capture-modal />

    <!-- Search Overlay Modal -->
    <x-search-modal />

    <!-- 1-Click Cash on Delivery Quick Order Modal -->
    <x-quick-order-modal />

    <!-- Product-Aware Floating WhatsApp & Messenger Chat -->
    <x-floating-chat :product="$product ?? null" />

    <!-- Footer -->
    <x-footer />

    @stack('scripts')
</body>
</html>
