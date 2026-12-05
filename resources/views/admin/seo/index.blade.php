@extends('admin.layouts.admin')

@section('title', 'SEO Manager')
@section('header_title', 'Dynamic SEO & Google Ranking Manager')

@section('content')

    <div class="max-w-5xl space-y-6">

        <!-- Live SEO Health & Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white border border-neutral-200 p-5 rounded-xs shadow-2xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 block">Product SEO Coverage</span>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="text-2xl font-extrabold text-neutral-900">{{ $productsWithSeo }} / {{ $totalProducts }}</span>
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-xs {{ $productsWithSeo === $totalProducts && $totalProducts > 0 ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $totalProducts > 0 ? round(($productsWithSeo / $totalProducts) * 100) : 0 }}%
                    </span>
                </div>
                <p class="text-[11px] text-neutral-500 mt-1">Active products with custom meta title &amp; description</p>
            </div>

            <div class="bg-white border border-neutral-200 p-5 rounded-xs shadow-2xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 block">Category SEO Coverage</span>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="text-2xl font-extrabold text-neutral-900">{{ $categoriesWithSeo }} / {{ $totalCategories }}</span>
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-xs {{ $categoriesWithSeo === $totalCategories && $totalCategories > 0 ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $totalCategories > 0 ? round(($categoriesWithSeo / $totalCategories) * 100) : 0 }}%
                    </span>
                </div>
                <p class="text-[11px] text-neutral-500 mt-1">Collections with targeted bag &amp; tote SEO tags</p>
            </div>

            <div class="bg-white border border-neutral-200 p-5 rounded-xs shadow-2xs flex flex-col justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 block">Auto-Fill Missing SEO</span>
                    <p class="text-[11px] text-neutral-600 mt-1">Generate Bangladesh-targeted tote &amp; handbag SEO tags for all empty products &amp; categories.</p>
                </div>
                <form action="{{ route('admin.seo.generate-missing') }}" method="POST" class="mt-3">
                    @csrf
                    <button type="submit" class="w-full px-4 py-2 bg-[#c9a66b] hover:bg-[#b59156] text-white text-[11px] font-bold uppercase tracking-wider transition cursor-pointer rounded-xs">
                        ⚡ Auto-Generate Missing SEO
                    </button>
                </form>
            </div>
        </div>

        <!-- Sitemap & Crawling URLs -->
        <div class="bg-white border border-neutral-200 p-5 rounded-xs shadow-2xs space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-neutral-200">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900">XML Sitemap &amp; Robots Endpoints</h3>
                    <p class="text-[11px] text-neutral-500">Submit your Sitemap URL inside Google Search Console so Google indexes every tote bag and handbag automatically.</p>
                </div>
                @if($isLocalUrl)
                    <span class="px-2.5 py-1 bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-bold uppercase rounded-xs">
                        ⚠ Localhost URL detected — set live APP_URL in .env on production
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                <div class="p-3 bg-neutral-50 border border-neutral-200 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <span class="text-[10px] font-bold uppercase text-neutral-500 block">Dynamic XML Sitemap</span>
                        <a href="{{ $sitemapUrl }}" target="_blank" class="font-mono text-blue-700 hover:underline truncate block">{{ $sitemapUrl }}</a>
                    </div>
                    <button type="button" onclick="navigator.clipboard.writeText('{{ $sitemapUrl }}'); this.innerText='Copied!';" class="px-3 py-1.5 bg-neutral-900 text-white text-[10px] font-bold uppercase shrink-0 cursor-pointer">Copy</button>
                </div>
                <div class="p-3 bg-neutral-50 border border-neutral-200 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <span class="text-[10px] font-bold uppercase text-neutral-500 block">Dynamic robots.txt</span>
                        <a href="{{ $robotsUrl }}" target="_blank" class="font-mono text-blue-700 hover:underline truncate block">{{ $robotsUrl }}</a>
                    </div>
                    <button type="button" onclick="navigator.clipboard.writeText('{{ $robotsUrl }}'); this.innerText='Copied!';" class="px-3 py-1.5 bg-neutral-900 text-white text-[10px] font-bold uppercase shrink-0 cursor-pointer">Copy</button>
                </div>
            </div>
        </div>

        <!-- Main Dynamic SEO Form -->
        <form action="{{ route('admin.seo.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6"
              x-data="{
                  title: @js(old('seo_home_title', $settings['seo_home_title'])),
                  desc: @js(old('seo_home_description', $settings['seo_home_description']))
              }">
            @csrf

            <!-- 1. Homepage & Global SEO + Live Google Preview -->
            <div class="bg-white border border-neutral-200 p-6 rounded-xs shadow-2xs space-y-5">
                <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900 pb-3 border-b border-neutral-200">
                    1. HOMEPAGE &amp; GLOBAL META TAGS
                </h3>

                <!-- Live Google SERP Preview -->
                <div class="p-4 bg-[#faf9f7] border border-neutral-200 rounded-xs space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#c9a66b] block mb-1.5">Google Search Live Preview</span>
                    <div class="text-xs text-neutral-600">{{ $appUrl }}</div>
                    <div class="text-base font-medium text-[#1a0dab] leading-snug" x-text="title || 'Moutoshi Handbag'"></div>
                    <div class="text-xs text-neutral-600 leading-relaxed" x-text="desc || 'Shop tote bags and handbags in Bangladesh.'"></div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="md:col-span-2">
                        <div class="flex justify-between items-center mb-1">
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700">Homepage Meta Title *</label>
                            <span class="text-[10px] font-mono" :class="title.length > 65 ? 'text-amber-600 font-bold' : 'text-neutral-500'" x-text="title.length + ' / 65 recommended'"></span>
                        </div>
                        <input type="text" name="seo_home_title" required x-model="title"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>

                    <div class="md:col-span-2">
                        <div class="flex justify-between items-center mb-1">
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700">Homepage Meta Description *</label>
                            <span class="text-[10px] font-mono" :class="desc.length > 160 ? 'text-amber-600 font-bold' : 'text-neutral-500'" x-text="desc.length + ' / 160 recommended'"></span>
                        </div>
                        <textarea name="seo_home_description" required rows="3" x-model="desc"
                                  class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black"></textarea>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Target Keywords (Comma-Separated)</label>
                        <textarea name="seo_home_keywords" rows="2"
                                  class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">{{ old('seo_home_keywords', $settings['seo_home_keywords']) }}</textarea>
                        <p class="text-[10px] text-neutral-400 mt-1">Include core Bangladesh search terms: tote bag, tote bag bangladesh, canvas tote bag, ladies handbag bd, shoulder bag.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Brand Title Suffix *</label>
                        <input type="text" name="seo_title_suffix" required value="{{ old('seo_title_suffix', $settings['seo_title_suffix']) }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Default Social Share (OG) Image Path / URL</label>
                        <input type="text" name="seo_default_og_image" value="{{ old('seo_default_og_image', $settings['seo_default_og_image']) }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black font-mono">
                        <input type="file" name="seo_default_og_image_file" accept="image/*" class="mt-2 w-full text-[11px] px-3 py-1.5 border border-neutral-300 bg-neutral-50">
                    </div>

                    <div class="md:col-span-2 pt-2 border-t border-neutral-100">
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Homepage SEO Intro Heading (H2)</label>
                        <input type="text" name="seo_home_intro_heading" value="{{ old('seo_home_intro_heading', $settings['seo_home_intro_heading']) }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Homepage SEO Content Paragraph</label>
                        <textarea name="seo_home_intro_text" rows="3"
                                  class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">{{ old('seo_home_intro_text', $settings['seo_home_intro_text']) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- 2. Search Engine Verification & Analytics -->
            <div class="bg-white border border-neutral-200 p-6 rounded-xs shadow-2xs space-y-5">
                <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900 pb-3 border-b border-neutral-200">
                    2. SEARCH CONSOLE VERIFICATION &amp; ANALYTICS
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Google Site Verification Code</label>
                        <input type="text" name="seo_google_verification" value="{{ old('seo_google_verification', $settings['seo_google_verification']) }}"
                               placeholder="content value only"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Bing Webmaster Verification</label>
                        <input type="text" name="seo_bing_verification" value="{{ old('seo_bing_verification', $settings['seo_bing_verification']) }}"
                               placeholder="msvalidate.01 code"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Facebook Domain Verification</label>
                        <input type="text" name="seo_facebook_domain_verification" value="{{ old('seo_facebook_domain_verification', $settings['seo_facebook_domain_verification']) }}"
                               placeholder="domain verification code"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Google Analytics 4 (GA4 ID)</label>
                        <input type="text" name="seo_ga4_id" value="{{ old('seo_ga4_id', $settings['seo_ga4_id']) }}"
                               placeholder="G-XXXXXXXXXX"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Google Tag Manager (GTM ID)</label>
                        <input type="text" name="seo_gtm_id" value="{{ old('seo_gtm_id', $settings['seo_gtm_id']) }}"
                               placeholder="GTM-XXXXXXX"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Meta / Facebook Pixel ID</label>
                        <input type="text" name="seo_fb_pixel_id" value="{{ old('seo_fb_pixel_id', $settings['seo_fb_pixel_id']) }}"
                               placeholder="123456789012345"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black font-mono">
                    </div>
                </div>
            </div>

            <!-- 3. Schema.org Organization & Local SEO -->
            <div class="bg-white border border-neutral-200 p-6 rounded-xs shadow-2xs space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-200">
                    <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900">
                        3. STRUCTURED DATA (JSON-LD SCHEMA FOR GOOGLE RICH RESULTS)
                    </h3>
                    <label class="flex items-center gap-2 text-xs font-bold cursor-pointer">
                        <input type="checkbox" name="seo_schema_enabled" value="1" {{ $settings['seo_schema_enabled'] === '1' ? 'checked' : '' }} class="w-4 h-4">
                        <span>Enable JSON-LD Schemas</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Organization / Store Name *</label>
                        <input type="text" name="seo_organization_name" required value="{{ old('seo_organization_name', $settings['seo_organization_name']) }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">City *</label>
                        <input type="text" name="seo_city" required value="{{ old('seo_city', $settings['seo_city']) }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Country Code *</label>
                        <input type="text" name="seo_country" required value="{{ old('seo_country', $settings['seo_country']) }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Price Range</label>
                        <input type="text" name="seo_price_range" value="{{ old('seo_price_range', $settings['seo_price_range']) }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>
                </div>
            </div>

            <!-- 4. Dynamic robots.txt Editor -->
            <div class="bg-white border border-neutral-200 p-6 rounded-xs shadow-2xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-200">
                    <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900">
                        4. DYNAMIC ROBOTS.TXT RULES
                    </h3>
                    <button type="submit" form="reset-robots-form" class="text-[11px] font-bold uppercase text-neutral-600 hover:text-black underline cursor-pointer">
                        Reset to Recommended Default
                    </button>
                </div>

                <textarea name="seo_robots_txt" rows="8"
                          class="w-full text-xs font-mono px-4 py-3 border border-neutral-300 bg-neutral-50 focus:outline-none focus:border-black">{{ old('seo_robots_txt', $settings['seo_robots_txt']) }}</textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-8 py-3.5 bg-[#1c1c1c] text-white text-xs font-bold uppercase tracking-[0.2em] hover:bg-black transition shadow-md cursor-pointer">
                    Save All SEO Settings
                </button>
            </div>
        </form>

        <form id="reset-robots-form" action="{{ route('admin.seo.reset-robots') }}" method="POST" class="hidden">
            @csrf
        </form>

        <!-- Actionable Checklist for the Store Owner -->
        <div class="bg-[#faf8f5] border border-neutral-200 p-6 rounded-xs space-y-3">
            <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900">
                Google Top Ranking Action Checklist (আপনার করণীয়)
            </h3>
            <ul class="list-disc pl-5 text-xs text-neutral-700 space-y-1.5 leading-relaxed">
                <li><strong>Live Domain &amp; HTTPS:</strong> Ensure your production <code>.env</code> has your real domain with HTTPS (e.g. <code>APP_URL=https://moutoshihandbag.shop</code>).</li>
                <li><strong>Google Search Console:</strong> Add your domain at search.google.com/search-console, paste the verification code in Section 2 above, and submit <code>{{ $sitemapUrl }}</code>.</li>
                <li><strong>Google Business Profile:</strong> Create a verified Google Business Profile in Dhaka with your phone, website link, and real bag photos to appear in local &amp; Google Maps searches.</li>
                <li><strong>Keyword-Rich Product Titles:</strong> Include terms buyers search in Bangladesh (e.g. "Canvas Tote Bag", "Embroidered Tote Bag", "Ladies Shoulder Bag", "College Bag") in product titles &amp; descriptions.</li>
            </ul>
        </div>

    </div>

@endsection
