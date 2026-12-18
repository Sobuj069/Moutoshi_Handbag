@extends('layouts.app')

@php
    $firstSlide = $banners->first();
    $firstSlideWebp = $firstSlide ? \App\Support\ImageOptimizer::webpUrl($firstSlide->image_url) : null;
    $slidesPayload = $banners->map(function ($b) {
        $arr = $b->toArray();
        $arr['image_url'] = \App\Support\ImageOptimizer::webpUrl($b->image_url);
        return $arr;
    })->values();
@endphp

@if($firstSlideWebp)
    @push('head_preload')
        <link rel="preload" as="image" href="{{ $firstSlideWebp }}" fetchpriority="high">
    @endpush
@endif

@section('content')

    <!-- 1. HERO SLIDESHOW CAROUSEL -->
    <section x-data="{
        currentSlide: 0,
        slides: {{ json_encode($slidesPayload) }},
        autoPlayTimer: null,
        init() {
            if (this.slides.length > 1) {
                this.autoPlayTimer = setInterval(() => {
                    this.nextSlide();
                }, 6000);
            }
        },
        nextSlide() {
            this.currentSlide = (this.currentSlide + 1) % this.slides.length;
        },
        prevSlide() {
            this.currentSlide = (this.currentSlide - 1 + this.slides.length) % this.slides.length;
        }
    }" class="relative w-full overflow-hidden bg-neutral-900 text-white min-h-[420px] sm:min-h-[550px] lg:min-h-[680px] flex items-center">

        @if($firstSlide)
            <!-- Server-rendered First Slide for Immediate LCP & SEO H1 -->
            <div x-show="currentSlide === 0"
                 class="absolute inset-0 w-full h-full">
                <img src="{{ $firstSlideWebp }}"
                     alt="{{ $firstSlide->title ?? 'Moutoshi Handbag — Premium Tote Bags & Ladies Handbags Bangladesh' }}"
                     width="1200"
                     height="800"
                     fetchpriority="high"
                     decoding="sync"
                     class="w-full h-full object-cover object-center brightness-75">
                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/35 to-black/35 flex items-center justify-center text-center p-6">
                    <div class="max-w-3xl space-y-4">
                        @if($firstSlide->badge)
                            <span class="inline-block bg-[#c9a66b] text-[#1c1c1c] text-[11px] font-extrabold tracking-[0.22em] uppercase px-4 py-1.5 shadow-sm">
                                {{ $firstSlide->badge }}
                            </span>
                        @endif
                        <h1 class="text-3xl sm:text-5xl lg:text-6xl font-extrabold uppercase tracking-[0.15em] text-white font-sans leading-tight">
                            {{ $firstSlide->title }}
                        </h1>
                        @if($firstSlide->subtitle)
                            <p class="text-sm sm:text-base text-neutral-100 tracking-wide font-light max-w-xl mx-auto">
                                {{ $firstSlide->subtitle }}
                            </p>
                        @endif
                        <div class="pt-4">
                            <a href="{{ $firstSlide->button_url ?: route('shop.index', 'all') }}"
                               class="inline-block bg-white text-[#1c1c1c] text-xs font-bold tracking-[0.2em] uppercase py-3.5 px-8 hover:bg-[#c9a66b] hover:text-[#1c1c1c] transition duration-300 shadow-lg">
                                {{ $firstSlide->button_text ?: 'SHOP NOW' }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="relative z-10 w-full text-center p-6">
                <h1 class="text-3xl sm:text-5xl lg:text-6xl font-extrabold uppercase tracking-[0.15em] text-white font-sans leading-tight">
                    Moutoshi Handbag — Tote Bags &amp; Handbags Bangladesh
                </h1>
            </div>
        @endif

        <template x-for="(slide, index) in slides" :key="slide.id">
            <div x-show="index > 0 && currentSlide === index"
                 x-cloak
                 x-transition:enter="transition ease-out duration-700 transform"
                 x-transition:enter-start="opacity-0 scale-105"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-500 transform"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="absolute inset-0 w-full h-full">
                
                <!-- Background Image -->
                <img :src="slide.image_url" 
                     :alt="slide.title || 'Moutoshi Handbag Collection'" 
                     width="1200"
                     height="800"
                     loading="lazy"
                     decoding="async"
                     class="w-full h-full object-cover object-center brightness-75">
                
                <!-- Overlay Gradient -->
                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/35 to-black/35 flex items-center justify-center text-center p-6">
                    <div class="max-w-3xl space-y-4">
                        <span x-show="slide.badge" 
                              x-text="slide.badge"
                              class="inline-block bg-[#c9a66b] text-[#1c1c1c] text-[11px] font-extrabold tracking-[0.22em] uppercase px-4 py-1.5 shadow-sm">
                        </span>
                        
                        <h2 class="text-3xl sm:text-5xl lg:text-6xl font-extrabold uppercase tracking-[0.15em] text-white font-sans leading-tight"
                            x-text="slide.title">
                        </h2>
                        
                        <p class="text-sm sm:text-base text-neutral-100 tracking-wide font-light max-w-xl mx-auto"
                           x-text="slide.subtitle">
                        </p>
                        
                        <div class="pt-4">
                            <a :href="slide.button_url || '/collections/all'" 
                               class="inline-block bg-white text-[#1c1c1c] text-xs font-bold tracking-[0.2em] uppercase py-3.5 px-8 hover:bg-[#c9a66b] hover:text-[#1c1c1c] transition duration-300 shadow-lg">
                                <span x-text="slide.button_text || 'SHOP NOW'"></span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- Carousel Controls -->
        <button type="button"
                @click="prevSlide()" 
                aria-label="Previous slide"
                class="absolute left-4 top-1/2 -translate-y-1/2 z-20 text-white/85 hover:text-white p-2.5 rounded-full bg-black/40 hover:bg-black/70 transition hidden sm:block cursor-pointer">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
        </button>
        <button type="button"
                @click="nextSlide()" 
                aria-label="Next slide"
                class="absolute right-4 top-1/2 -translate-y-1/2 z-20 text-white/85 hover:text-white p-2.5 rounded-full bg-black/40 hover:bg-black/70 transition hidden sm:block cursor-pointer">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
        </button>

        <!-- Indicators -->
        <div class="absolute bottom-5 inset-x-0 flex justify-center gap-1 z-20">
            <template x-for="(slide, index) in slides" :key="'dot-' + index">
                <button type="button"
                        @click="currentSlide = index" 
                        :aria-label="'Go to slide ' + (index + 1)"
                        :aria-current="currentSlide === index ? 'true' : 'false'"
                        class="p-2 flex items-center justify-center cursor-pointer">
                    <span class="block h-1.5 transition-all duration-300 rounded-full"
                          :class="currentSlide === index ? 'w-8 bg-white' : 'w-2 bg-white/50'"></span>
                </button>
            </template>
        </div>
    </section>

    <!-- 2. INFINITE MARQUEE TICKER RIBBON -->
    <div class="bg-[#1c1c1c] text-white py-3.5 overflow-hidden border-y border-neutral-800">
        <div class="animate-marquee whitespace-nowrap text-xs font-semibold tracking-[0.25em] uppercase flex items-center">
            <span class="mx-6">HANDBAG HAVEN</span>
            <span class="text-[#c9a66b]">★</span>
            <span class="mx-6">MOUTOSHI HANDBAG BANGLADESH</span>
            <span class="text-[#c9a66b]">★</span>
            <span class="mx-6">PREMIUM CANVAS TOTE &amp; FASHION BAGS</span>
            <span class="text-[#c9a66b]">★</span>
            <span class="mx-6">CASH ON DELIVERY ALL OVER BANGLADESH</span>
            <span class="text-[#c9a66b]">★</span>
            <span class="mx-6">7 DAYS HASSLE-FREE EXCHANGE</span>
            <span class="text-[#c9a66b]">★</span>
            <span class="mx-6">MOUTOSHI HANDBAG BANGLADESH</span>
            <span class="text-[#c9a66b]">★</span>
            <span class="mx-6">DISCOVER YOUR STYLE AT HANDBAG HAVEN</span>
            <span class="text-[#c9a66b]">★</span>
        </div>
    </div>

    <!-- 3. SHOP BY CATEGORY (CIRCLE / GRID HIGHLIGHTS) -->
    <section class="py-14 sm:py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-10">
            <span class="text-[11px] font-bold tracking-[0.25em] uppercase text-[#85622a] block mb-1">CURATED SELECTIONS</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold uppercase tracking-[0.15em] text-neutral-900 font-sans">
                EXPLORE CATEGORIES
            </h2>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-4 sm:gap-6 text-center">
            @foreach($categories as $cat)
                <a href="{{ route('shop.index', $cat->slug) }}" class="group block">
                    <div class="w-20 h-20 sm:w-24 sm:h-24 mx-auto rounded-full overflow-hidden border-2 border-neutral-200 group-hover:border-[#85622a] transition-all duration-300 shadow-sm p-0.5">
                        <img src="{{ \App\Support\ImageOptimizer::webpUrl($cat->image_url, true) }}" 
                             alt="{{ $cat->name }} — Moutoshi Handbag Bangladesh" 
                             width="96"
                             height="96"
                             loading="lazy"
                             decoding="async"
                             class="w-full h-full object-cover object-center rounded-full group-hover:scale-110 transition duration-500">
                    </div>
                    <span class="mt-3 block text-xs font-semibold uppercase tracking-wider text-neutral-800 group-hover:text-[#85622a] transition">
                        {{ $cat->name }}
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    <!-- 4. JUST LANDED (FEATURED / NEW ARRIVALS) -->
    <section class="py-12 bg-[#faf9f7] border-y border-neutral-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row items-center justify-between mb-10 gap-4">
                <div>
                    <span class="text-[11px] font-bold tracking-[0.25em] uppercase text-[#85622a] block mb-1">AUTUMN / WINTER 2026</span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold uppercase tracking-[0.15em] text-neutral-900 font-sans">
                        JUST LANDED
                    </h2>
                </div>
                <a href="{{ route('shop.index', 'all') }}" 
                   class="text-xs font-bold tracking-[0.18em] uppercase text-neutral-900 hover:text-[#85622a] transition flex items-center gap-1.5 pb-1 border-b-2 border-neutral-900 hover:border-[#85622a]">
                    <span>VIEW ALL PRODUCTS</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                </a>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6 lg:gap-8">
                @foreach($justLanded as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </div>
    </section>

    <!-- 4B. CUSTOM HOODIE STUDIO SECTION (PERSONALIZE WITH YOUR NAME OR FAVORITE WORD) -->
    @if(isset($hoodieProducts) && $hoodieProducts->count() > 0)
        <section id="custom-hoodie-section" class="py-14 sm:py-20 bg-white border-b border-neutral-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-8 gap-4">
                    <div>
                        <span class="text-[11px] font-bold tracking-[0.25em] uppercase text-[#85622a] block mb-1">
                            ✦ NEW DROP • CUSTOMIZE YOUR OWN HOODIE
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-extrabold uppercase tracking-[0.14em] text-neutral-900 font-sans">
                            CUSTOM NAME HOODIE STUDIO
                        </h2>
                        <p class="text-xs sm:text-sm text-neutral-600 mt-1.5 max-w-2xl">
                            নিজের নাম বা প্রিয় শব্দ লিখে সাথে সাথে লাইভ প্রিভিউ দেখুন এবং অর্ডার করুন প্রিমিয়াম ৩৫০ জিএসএম ফ্লিস হুডি।
                        </p>
                    </div>
                    <a href="{{ route('hoodies.studio') }}"
                       class="text-xs font-bold tracking-[0.18em] uppercase text-neutral-900 hover:text-[#85622a] transition flex items-center gap-1.5 pb-1 border-b-2 border-neutral-900 hover:border-[#85622a] self-start sm:self-auto shrink-0">
                        <span>OPEN FULL STUDIO</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                    </a>
                </div>

                <!-- Live Interactive Hoodie Customizer -->
                <x-hoodie-customizer :products="$hoodieProducts" :compact="true" instance-id="home_studio" />

                <!-- Quick Hoodie Cards Strip -->
                <div class="mt-10 grid grid-cols-2 md:grid-cols-3 gap-4 sm:gap-6">
                    @foreach($hoodieProducts->take(3) as $hoodieItem)
                        <x-product-card :product="$hoodieItem" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- 5. EDITORIAL SPLIT PROMO BANNER (HANDCRAFTED & UTILITY) -->
    <section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="sr-only">Featured Collections</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            
            <!-- Left Banner -->
            <div class="relative group overflow-hidden bg-neutral-900 min-h-[380px] sm:min-h-[460px] flex items-end p-8 text-white">
                <img src="{{ \App\Support\ImageOptimizer::webpUrl(asset('assets/images/bags/moutoshi-bag-02.jpg')) }}" 
                     alt="Hand-Embroidered Wildflower Tote" 
                     width="800"
                     height="1063"
                     loading="lazy"
                     decoding="async"
                     class="absolute inset-0 w-full h-full object-cover object-center brightness-75 group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/40 to-transparent" aria-hidden="true"></div>
                <div class="relative z-10 space-y-3">
                    <span class="text-[11px] font-bold tracking-[0.25em] uppercase text-[#e5c78e] block">HANDCRAFTED AESTHETICS</span>
                    <h3 class="text-2xl sm:text-3xl font-extrabold uppercase tracking-wider text-white font-sans">
                        THE WILDFLOWER EMBROIDERY DROP
                    </h3>
                    <p class="text-xs text-neutral-100 max-w-md font-light leading-relaxed">
                        Exquisite botanical needlework on heavy unbleached cotton canvas. Lightweight yet built to carry your daily essentials.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('shop.index', 'tote-bags') }}" 
                           class="inline-block bg-white text-[#1c1c1c] text-xs font-bold tracking-[0.18em] uppercase py-3 px-6 hover:bg-[#c9a66b] hover:text-[#1c1c1c] transition">
                            EXPLORE EMBROIDERED TOTES
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right Banner -->
            <div class="relative group overflow-hidden bg-neutral-900 min-h-[380px] sm:min-h-[460px] flex items-end p-8 text-white">
                <img src="{{ \App\Support\ImageOptimizer::webpUrl(asset('assets/images/bags/moutoshi-bag-05.jpg')) }}" 
                     alt="Multi-Pocket Utility Canvas Bag" 
                     width="800"
                     height="1063"
                     loading="lazy"
                     decoding="async"
                     class="absolute inset-0 w-full h-full object-cover object-center brightness-75 group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/40 to-transparent" aria-hidden="true"></div>
                <div class="relative z-10 space-y-3">
                    <span class="text-[11px] font-bold tracking-[0.25em] uppercase text-[#e5c78e] block">CAMPUS &amp; WORKSPACE UTILITY</span>
                    <h3 class="text-2xl sm:text-3xl font-extrabold uppercase tracking-wider text-white font-sans">
                        MULTI-POCKET CANVAS TOTES
                    </h3>
                    <p class="text-xs text-neutral-100 max-w-md font-light leading-relaxed">
                        Dedicated quick-access front pockets for phone, keys &amp; cards. Fits 15-inch laptops and notebooks with ease.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('shop.index', 'shoulder-bags') }}" 
                           class="inline-block bg-white text-[#1c1c1c] text-xs font-bold tracking-[0.18em] uppercase py-3 px-6 hover:bg-[#c9a66b] hover:text-[#1c1c1c] transition">
                            SHOP UTILITY BAGS
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- 6. BEST SELLERS / SALE GRID -->
    <section class="py-14 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 border-t border-neutral-200">
        <div class="text-center mb-10">
            <span class="text-[11px] font-bold tracking-[0.25em] uppercase text-[#85622a] block mb-1">MOST LOVED BY CUSTOMERS</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold uppercase tracking-[0.15em] text-neutral-900 font-sans">
                BEST SELLING BAGS
            </h2>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6 lg:gap-8">
            @foreach($featuredProducts as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    </section>

    <!-- 7. LIVE VIDEO SHOWCASE (LAZY-LOADED REAL REELS OF MOUTOSHI BAGS) -->
    <section class="py-16 bg-[#161616] text-white" id="live-reels-section">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row items-center justify-between mb-10 gap-4 text-center sm:text-left">
                <div>
                    <span class="text-[11px] font-bold tracking-[0.25em] uppercase text-[#e5c78e] block mb-1">REAL QUALITY • LIVE REELS</span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold uppercase tracking-[0.15em] font-sans">
                        SEE OUR BAGS IN REAL LIFE
                    </h2>
                    <p class="text-xs text-neutral-300 mt-1 max-w-xl">ভিডিওতে দেখুন আমাদের প্রতিটি ক্যানভাস টোট ব্যাগের খাঁটি কাপড়, নিখুঁত এম্ব্রয়ডারি ফিনিশিং এবং ধারণক্ষমতা।</p>
                </div>
                <a href="{{ route('shop.index', 'all') }}" 
                   class="text-xs font-bold tracking-[0.18em] uppercase text-white hover:text-[#e5c78e] transition flex items-center gap-1.5 pb-1 border-b-2 border-white hover:border-[#e5c78e]">
                    <span>EXPLORE ALL BAGS</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @php
                    $reels = [
                        ['video' => 'assets/videos/bag-video-01.mp4', 'poster' => 'assets/images/bags/moutoshi-bag-02.jpg', 'badge' => 'HD VIDEO', 'title' => 'Wildflower Embroidery', 'desc' => 'Detailed texture & floral threadwork', 'price' => '৳ 750', 'slug' => 'tote-bags'],
                        ['video' => 'assets/videos/bag-video-02.mp4', 'poster' => 'assets/images/bags/moutoshi-bag-05.jpg', 'badge' => 'CAPACITY REEL', 'title' => 'Multi-Pocket Utility', 'desc' => 'Pockets for phone, pens & daily items', 'price' => '৳ 850', 'slug' => 'tote-bags'],
                        ['video' => 'assets/videos/bag-video-03.mp4', 'poster' => 'assets/images/bags/moutoshi-bag-06.jpg', 'badge' => 'STYLING REEL', 'title' => 'Everyday Campus Look', 'desc' => 'Comfortable wide shoulder strap', 'price' => '৳ 790', 'slug' => 'shoulder-bags'],
                        ['video' => 'assets/videos/bag-video-04.mp4', 'poster' => 'assets/images/bags/moutoshi-bag-12.jpg', 'badge' => '360° SHOWCASE', 'title' => 'Floral Duo Set', 'desc' => '2-in-1 matching aesthetic bag duo', 'price' => '৳ 1,350', 'slug' => 'sync-set-bags'],
                    ];
                @endphp
                @foreach($reels as $reel)
                    <div class="bg-neutral-900 border border-neutral-800 rounded-sm overflow-hidden group shadow-lg flex flex-col">
                        <div class="relative aspect-[9/16] bg-black overflow-hidden">
                            <video data-src="{{ asset($reel['video']) }}"
                                   poster="{{ \App\Support\ImageOptimizer::webpUrl(asset($reel['poster']), true) }}"
                                   preload="none"
                                   class="lazy-reel-video w-full h-full object-cover"
                                   loop muted playsinline controls
                                   aria-label="{{ $reel['title'] }} showcase video"></video>
                            <span class="absolute top-3 left-3 bg-black/75 backdrop-blur-xs text-[10px] uppercase font-bold tracking-wider px-2.5 py-1 rounded-xs text-[#e5c78e]">
                                {{ $reel['badge'] }}
                            </span>
                        </div>
                        <div class="p-4 flex flex-col justify-between flex-1">
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-white">{{ $reel['title'] }}</h3>
                                <p class="text-[11px] text-neutral-300 mt-1">{{ $reel['desc'] }}</p>
                            </div>
                            <div class="pt-3 mt-3 border-t border-neutral-800 flex items-center justify-between">
                                <span class="text-xs font-bold text-[#e5c78e]">{{ $reel['price'] }}</span>
                                <a href="{{ route('shop.index', $reel['slug']) }}" class="text-[11px] uppercase font-bold tracking-wider text-white hover:text-[#e5c78e] underline">View Bag</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 8. VALUE PROPOSITIONS & TRUST BADGES -->
    <section class="bg-[#faf8f5] py-14 border-y border-neutral-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="sr-only">Why Shop With Moutoshi Handbag</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 text-center sm:text-left">
                
                <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4">
                    <div class="w-12 h-12 rounded-full bg-[#1c1c1c] text-[#e5c78e] flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"></path></svg>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900 font-sans">FAST NATIONWIDE DELIVERY</h3>
                        <p class="text-xs text-neutral-600 mt-1">24-48 hours inside Dhaka, 48-72 hours across Bangladesh.</p>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4">
                    <div class="w-12 h-12 rounded-full bg-[#1c1c1c] text-[#e5c78e] flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900 font-sans">CASH ON DELIVERY</h3>
                        <p class="text-xs text-neutral-600 mt-1">Check your parcel in front of the delivery person before paying.</p>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4">
                    <div class="w-12 h-12 rounded-full bg-[#1c1c1c] text-[#e5c78e] flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900 font-sans">7-DAY EASY EXCHANGE</h3>
                        <p class="text-xs text-neutral-600 mt-1">Found any size or color mismatch? Instant replacement guaranteed.</p>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4">
                    <div class="w-12 h-12 rounded-full bg-[#1c1c1c] text-[#e5c78e] flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900 font-sans">100% QUALITY PROMISE</h3>
                        <p class="text-xs text-neutral-600 mt-1">Heavy-duty washable canvas, durable stitching &amp; reinforced handles.</p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- 9. COMMUNITY & REAL LOOKBOOK FEED -->
    <section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-8">
            <span class="text-[11px] font-bold tracking-[0.25em] uppercase text-[#85622a] block mb-1">#MOUTOSHIHANDBAG</span>
            <h2 class="text-2xl font-extrabold uppercase tracking-[0.15em] text-neutral-900 font-sans">
                DISCOVER YOUR STYLE AT HANDBAG HAVEN
            </h2>
            <p class="text-xs text-neutral-600 mt-1">আমাদের আসল কাস্টমার ও ফটোশুটের ছবিসমূহ</p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach([
                ['file' => 'assets/images/bags/moutoshi-bag-02.jpg', 'alt' => 'Moutoshi Wildflower Bag'],
                ['file' => 'assets/images/bags/moutoshi-bag-05.jpg', 'alt' => 'Moutoshi Multi-Pocket Tote'],
                ['file' => 'assets/images/bags/moutoshi-bag-06.jpg', 'alt' => 'Moutoshi Blue Blossom Tote'],
                ['file' => 'assets/images/bags/moutoshi-bag-12.jpg', 'alt' => 'Moutoshi Outdoor Canvas Bag'],
                ['file' => 'assets/images/bags/moutoshi-bag-13.jpg', 'alt' => 'Moutoshi Hand-Carry Shopper'],
                ['file' => 'assets/images/bags/moutoshi-bag-16.jpg', 'alt' => 'Moutoshi Lifestyle Tote'],
            ] as $look)
                <div class="aspect-[3/4] overflow-hidden bg-neutral-100 group shadow-xs">
                    <img src="{{ \App\Support\ImageOptimizer::webpUrl(asset($look['file']), true) }}"
                         alt="{{ $look['alt'] }}"
                         width="400"
                         height="533"
                         loading="lazy"
                         decoding="async"
                         class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                </div>
            @endforeach
        </div>
    </section>

    <!-- 10. DYNAMIC SEO BRAND & COLLECTION GUIDE -->
    @if(!empty($seoSettings['seo_home_intro_heading']) || !empty($seoSettings['seo_home_intro_text']))
        <section class="bg-[#faf8f5] border-t border-neutral-200 py-12">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-4">
                <h2 class="text-lg sm:text-xl font-extrabold uppercase tracking-[0.12em] text-neutral-900 font-sans">
                    {{ $seoSettings['seo_home_intro_heading'] }}
                </h2>
                <p class="text-xs sm:text-sm text-neutral-700 font-light leading-relaxed max-w-3xl mx-auto">
                    {{ $seoSettings['seo_home_intro_text'] }}
                </p>
                <div class="pt-2 flex flex-wrap items-center justify-center gap-2 text-[11px] uppercase tracking-wider font-semibold">
                    @foreach($categories->take(6) as $seoCat)
                        <a href="{{ route('shop.index', $seoCat->slug) }}"
                           class="px-3 py-1.5 bg-white border border-neutral-200 text-neutral-800 hover:border-[#85622a] hover:text-[#85622a] transition">
                            {{ $seoCat->name }}
                        </a>
                    @endforeach
                    <a href="{{ route('blog.index') }}"
                       class="px-3 py-1.5 bg-white border border-neutral-200 text-neutral-800 hover:border-[#85622a] hover:text-[#85622a] transition">
                        Tote Bag Guides
                    </a>
                </div>
            </div>
        </section>
    @endif

    @push('scripts')
    <script>
        (function () {
            const videos = document.querySelectorAll('video.lazy-reel-video[data-src]');
            if (!videos.length) return;
            const loadVideo = (video) => {
                if (video.dataset.loaded) return;
                video.dataset.loaded = '1';
                video.src = video.dataset.src;
                video.load();
                video.play().catch(() => {});
            };
            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            loadVideo(entry.target);
                            observer.unobserve(entry.target);
                        }
                    });
                }, { rootMargin: '200px 0px' });
                videos.forEach((v) => observer.observe(v));
            } else {
                videos.forEach(loadVideo);
            }
        })();
    </script>
    @endpush

@endsection
