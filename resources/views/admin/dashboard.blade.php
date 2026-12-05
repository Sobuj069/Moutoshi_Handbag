@extends('admin.layouts.admin')

@section('title', 'Admin Dashboard')
@section('header_title', 'Analytics & Store Overview')

@section('content')

    @php
        $funnel = $analytics['funnel'];
        $seoStatus = $analytics['seo_status'];
        $series = $analytics['daily_series'];
        $trafficSources = $analytics['traffic_sources'];
        $prodSeoPct = $seoStatus['active_products'] > 0 ? round(($seoStatus['products_with_seo'] / $seoStatus['active_products']) * 100) : 0;
        $catSeoPct = $seoStatus['total_categories'] > 0 ? round(($seoStatus['categories_with_seo'] / $seoStatus['total_categories']) * 100) : 0;
    @endphp

    <div class="max-w-[1600px] mx-auto space-y-6">

        <!-- Executive Hero Banner (High-Contrast Dark Obsidian & Gold) -->
        <div class="rounded-xl p-6 text-white shadow-md border border-neutral-800"
             style="background: linear-gradient(135deg, #141414 0%, #1f1f1f 55%, #2c2316 100%);">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-5">
                <div class="space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span class="text-[11px] font-bold uppercase tracking-[0.22em] text-[#c9a66b]">Live Store Intelligence</span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-extrabold tracking-wide text-white font-sans normal-case">
                        Moutoshi Handbag Performance &amp; SEO Dashboard
                    </h2>
                    <div class="flex flex-wrap items-center gap-3 pt-1 text-xs">
                        <span class="px-3 py-1 rounded-full bg-white/10 border border-white/10 text-neutral-200">
                            Today: <strong class="text-white">৳ {{ number_format($todaySales, 0) }}</strong> ({{ $todayOrders }} orders)
                        </span>
                        <span class="px-3 py-1 rounded-full bg-white/10 border border-white/10 text-neutral-200">
                            Last {{ $days }}d Sales: <strong class="text-[#c9a66b]">৳ {{ number_format($periodSales, 0) }}</strong>
                        </span>
                        <span class="px-3 py-1 rounded-full bg-white/10 border border-white/10 text-neutral-200">
                            Avg Order: <strong class="text-white">৳ {{ number_format($avgOrderValue, 0) }}</strong>
                        </span>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                    <!-- Range Switcher -->
                    <div class="inline-flex rounded-lg bg-black/40 p-1 border border-white/10 w-fit">
                        <a href="{{ route('admin.dashboard', ['range' => '7d']) }}"
                           class="px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider rounded-md transition {{ $range === '7d' ? 'bg-[#c9a66b] text-white' : 'text-neutral-300 hover:text-white' }}">
                            7 Days
                        </a>
                        <a href="{{ route('admin.dashboard', ['range' => '30d']) }}"
                           class="px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider rounded-md transition {{ $range === '30d' ? 'bg-[#c9a66b] text-white' : 'text-neutral-300 hover:text-white' }}">
                            30 Days
                        </a>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('admin.products.create') }}"
                           class="px-4 py-2 bg-[#c9a66b] text-white text-xs font-bold uppercase tracking-wider rounded-lg hover:bg-[#b8955a] transition">
                            + Add Product
                        </a>
                        <a href="{{ route('admin.analytics.index') }}"
                           class="px-4 py-2 bg-white/10 text-white text-xs font-bold uppercase tracking-wider rounded-lg hover:bg-white/20 transition border border-white/15">
                            Full Funnel
                        </a>
                        <a href="{{ route('admin.seo.index') }}"
                           class="px-4 py-2 bg-white text-[#1c1c1c] text-xs font-bold uppercase tracking-wider rounded-lg hover:bg-neutral-100 transition">
                            SEO Manager
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4 Executive KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            <!-- Total Revenue -->
            <div class="bg-white rounded-xl border border-neutral-200/90 p-5 shadow-xs hover:shadow-md transition">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-400">Total Revenue</span>
                        <div class="text-2xl sm:text-3xl font-extrabold text-neutral-900 mt-1">৳ {{ number_format($totalSales, 0) }}</div>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-neutral-100 flex items-center justify-between text-[11px]">
                    <span class="text-neutral-500 font-medium">{{ $totalOrders }} orders ({{ $pendingOrders }} pending)</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold">{{ $totalProducts }} bags</span>
                </div>
            </div>

            <!-- Visitors & Google SEO -->
            <div class="bg-white rounded-xl border border-neutral-200/90 p-5 shadow-xs hover:shadow-md transition">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-400">Visitors ({{ $days }} Days)</span>
                        <div class="text-2xl sm:text-3xl font-extrabold text-neutral-900 mt-1">{{ number_format($funnel['visitors']) }}</div>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-neutral-100 flex items-center justify-between text-[11px]">
                    <span class="text-blue-700 font-bold">Google SEO: {{ $analytics['google_visitors'] }}</span>
                    <span class="text-neutral-500 font-medium">{{ $funnel['page_views'] }} page views</span>
                </div>
            </div>

            <!-- Product Views -> Cart -->
            <div class="bg-white rounded-xl border border-neutral-200/90 p-5 shadow-xs hover:shadow-md transition">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-400">Views → Add to Cart</span>
                        <div class="text-2xl sm:text-3xl font-extrabold text-neutral-900 mt-1">
                            {{ $funnel['product_views'] }} <span class="text-lg font-bold text-neutral-300">→</span> {{ $funnel['add_to_cart'] }}
                        </div>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-amber-50 text-[#c9a66b] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-neutral-100 flex items-center justify-between text-[11px]">
                    <span class="text-amber-700 font-bold">{{ $funnel['abandoned_carts'] }} left in cart</span>
                    <span class="px-2 py-0.5 rounded-full bg-neutral-100 text-neutral-700 font-bold">Conv: {{ $funnel['overall_conversion_rate'] }}%</span>
                </div>
            </div>

            <!-- Abandoned Checkouts -->
            <div class="bg-white rounded-xl border border-red-200/90 p-5 shadow-xs hover:shadow-md transition">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-red-600">Abandoned Checkouts</span>
                        <div class="text-2xl sm:text-3xl font-extrabold text-red-700 mt-1">{{ $funnel['abandoned_checkouts'] }}</div>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-red-100 flex items-center justify-between text-[11px]">
                    <span class="text-red-600 font-bold">৳ {{ number_format($funnel['abandoned_checkout_value'], 0) }} unpurchased</span>
                    <span class="text-neutral-500 font-medium">Drop: {{ $funnel['checkout_drop_rate'] }}%</span>
                </div>
            </div>
        </div>

        <!-- Charts Row 1: Revenue & Visitors Combo Chart + Order Status Doughnut -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 min-w-0 bg-white rounded-xl border border-neutral-200/90 p-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 mb-4 border-b border-neutral-100">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900">
                            REVENUE (৳), VISITORS &amp; GOOGLE SEO TREND ({{ $days }} DAYS)
                        </h3>
                        <p class="text-[11px] text-neutral-500 mt-0.5">Daily sales revenue bars overlaid with total storefront visitors and Google Search clicks</p>
                    </div>
                    <span class="px-2.5 py-1 bg-neutral-100 text-neutral-700 text-[10px] font-bold uppercase rounded-full w-fit">
                        Live Chart
                    </span>
                </div>
                <div class="relative w-full" style="height: 290px;">
                    <canvas id="dashboardTrendChart"></canvas>
                </div>
            </div>

            <div class="lg:col-span-4 min-w-0 bg-white rounded-xl border border-neutral-200/90 p-6 shadow-xs flex flex-col justify-between">
                <div class="pb-3 mb-3 border-b border-neutral-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900">ORDER STATUS BREAKDOWN</h3>
                        <p class="text-[11px] text-neutral-500 mt-0.5">All {{ $totalOrders }} store orders</p>
                    </div>
                    <a href="{{ route('admin.orders.index') }}" class="text-[11px] font-bold text-[#c9a66b] hover:underline uppercase">Orders →</a>
                </div>
                <div class="relative w-full flex items-center justify-center" style="height: 200px;">
                    <canvas id="dashboardOrderStatusChart"></canvas>
                </div>
                <div class="grid grid-cols-2 gap-x-4 gap-y-1.5 pt-4 mt-4 border-t border-neutral-100 text-xs">
                    @foreach($orderStatusChart['labels'] as $idx => $statusLabel)
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-1.5 text-neutral-600">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $orderStatusChart['colors'][$idx] }}"></span>
                                {{ $statusLabel }}
                            </span>
                            <span class="font-bold text-neutral-900">{{ $orderStatusChart['values'][$idx] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Charts Row 2: 7-Day Customer Journey Funnel + Traffic Sources -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 min-w-0 bg-white rounded-xl border border-neutral-200/90 p-6 shadow-xs">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-neutral-100">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900">
                            7-DAY CUSTOMER JOURNEY FUNNEL
                        </h3>
                        <p class="text-[11px] text-neutral-500 mt-0.5">Track exactly where shoppers move from visit to checkout and purchase</p>
                    </div>
                    <a href="{{ route('admin.analytics.index') }}" class="text-[11px] font-bold text-[#c9a66b] hover:underline uppercase">Full Report →</a>
                </div>
                <div class="relative w-full" style="height: 250px;">
                    <canvas id="dashboardFunnelChart"></canvas>
                </div>
            </div>

            <div class="lg:col-span-5 min-w-0 bg-white rounded-xl border border-neutral-200/90 p-6 shadow-xs flex flex-col justify-between">
                <div class="pb-3 mb-3 border-b border-neutral-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900">TRAFFIC SOURCES ({{ $days }}D)</h3>
                        <p class="text-[11px] text-neutral-500 mt-0.5">Google SEO vs Facebook vs Direct visitors</p>
                    </div>
                    <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-blue-50 text-blue-700">Attribution</span>
                </div>
                <div class="relative w-full flex items-center justify-center" style="height: 185px;">
                    <canvas id="dashboardSourcesChart"></canvas>
                </div>
                <div class="pt-3 mt-3 border-t border-neutral-100 space-y-1.5 text-xs">
                    @forelse(array_slice($trafficSources, 0, 4) as $src)
                        <div class="flex items-center justify-between">
                            <span class="text-neutral-700 font-medium">{{ $src['source'] }}</span>
                            <span class="font-bold text-neutral-900">{{ $src['visits'] }} visits <span class="text-[10px] text-neutral-400 font-normal">({{ $src['orders'] }} orders)</span></span>
                        </div>
                    @empty
                        <p class="text-[11px] text-neutral-400 text-center">Waiting for live storefront visitors — counts update automatically in real time.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Charts Row 3: Bag Catalog by Category Bar Chart + SEO Health & Search Terms -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 min-w-0 bg-white rounded-xl border border-neutral-200/90 p-6 shadow-xs">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-neutral-100">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900">TOP BAG CATEGORIES INVENTORY</h3>
                        <p class="text-[11px] text-neutral-500 mt-0.5">Active bags per collection ({{ $totalProducts }} live products • {{ $lowStockProducts }} low stock)</p>
                    </div>
                    <a href="{{ route('admin.categories.index') }}" class="text-[11px] font-bold text-[#c9a66b] hover:underline uppercase">Categories →</a>
                </div>
                <div class="relative w-full" style="height: 240px;">
                    <canvas id="dashboardCategoryChart"></canvas>
                </div>
            </div>

            <div class="lg:col-span-5 min-w-0 bg-white rounded-xl border border-neutral-200/90 p-6 shadow-xs flex flex-col justify-between space-y-5">
                <div>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-neutral-100">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900">SEO HEALTH &amp; SEARCH TERMS</h3>
                        <a href="{{ route('admin.seo.index') }}" class="text-[11px] font-bold text-[#c9a66b] hover:underline uppercase">SEO Manager →</a>
                    </div>

                    <div class="space-y-3.5 text-xs">
                        <div>
                            <div class="flex justify-between mb-1">
                                <span class="text-neutral-600 font-medium">Product SEO Coverage</span>
                                <span class="font-bold text-neutral-900">{{ $seoStatus['products_with_seo'] }}/{{ $seoStatus['active_products'] }} ({{ $prodSeoPct }}%)</span>
                            </div>
                            <div class="w-full h-2.5 bg-neutral-100 rounded-full overflow-hidden">
                                <div class="h-full bg-[#c9a66b] rounded-full" style="width: {{ $prodSeoPct }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between mb-1">
                                <span class="text-neutral-600 font-medium">Category SEO Coverage</span>
                                <span class="font-bold text-neutral-900">{{ $seoStatus['categories_with_seo'] }}/{{ $seoStatus['total_categories'] }} ({{ $catSeoPct }}%)</span>
                            </div>
                            <div class="w-full h-2.5 bg-neutral-100 rounded-full overflow-hidden">
                                <div class="h-full bg-[#1c1c1c] rounded-full" style="width: {{ $catSeoPct }}%"></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 pt-2">
                            <div class="p-3 rounded-lg border {{ $seoStatus['google_verified'] ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-200 text-amber-800' }}">
                                <span class="text-[10px] font-bold uppercase block">Google Console</span>
                                <span class="font-bold">{{ $seoStatus['google_verified'] ? '✓ Verified' : '⚠ Pending' }}</span>
                            </div>
                            <div class="p-3 rounded-lg border {{ $seoStatus['ga4_configured'] ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-neutral-50 border-neutral-200 text-neutral-700' }}">
                                <span class="text-[10px] font-bold uppercase block">GA4 / Pixel</span>
                                <span class="font-bold">{{ $seoStatus['ga4_configured'] ? 'GA4 ✓' : 'GA4 —' }} | {{ $seoStatus['pixel_configured'] ? 'Pixel ✓' : 'Pixel —' }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-neutral-100">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 block mb-2">Top Customer Search Terms</span>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse($analytics['top_searches']->take(6) as $term)
                            <span class="px-2.5 py-1 bg-neutral-100 text-neutral-800 text-[11px] font-medium rounded-full">
                                {{ $term->search_query }} <strong class="text-[#c9a66b]">({{ $term->search_count }})</strong>
                            </span>
                        @empty
                            <span class="text-xs text-neutral-400">No store searches recorded yet.</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 4: Abandoned Checkouts + Recent Customer Orders -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <div class="xl:col-span-5 bg-white rounded-xl border border-neutral-200/90 shadow-xs overflow-hidden">
                <div class="px-5 py-4 bg-red-50/70 border-b border-red-100 flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-red-900">
                            Abandoned Checkouts (Checkout গিয়াছে কিন্তু কেনেনি)
                        </h3>
                        <p class="text-[11px] text-red-700">Unfinished checkouts in the last {{ $days }} days</p>
                    </div>
                    <a href="{{ route('admin.analytics.index') }}#abandoned-checkouts" class="text-[11px] font-bold text-red-700 hover:underline uppercase shrink-0">
                        View All →
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-neutral-700">
                        <thead class="bg-neutral-50 border-b border-neutral-200 text-[10px] uppercase font-bold text-neutral-500">
                            <tr>
                                <th class="py-2.5 px-4">Customer &amp; Source</th>
                                <th class="py-2.5 px-4">Bags Left</th>
                                <th class="py-2.5 px-4 text-right">Subtotal / Call</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            @forelse($analytics['abandoned_checkout_sessions']->take(5) as $abandoned)
                                <tr class="hover:bg-neutral-50 transition align-top">
                                    <td class="py-3 px-4">
                                        @if($abandoned->customer_name || $abandoned->customer_phone)
                                            <span class="font-bold text-neutral-900 block">{{ $abandoned->customer_name ?: 'Customer' }}</span>
                                            @if($abandoned->customer_phone)
                                                <a href="tel:{{ $abandoned->customer_phone }}" class="text-[11px] font-bold text-blue-700 hover:underline block">{{ $abandoned->customer_phone }}</a>
                                            @endif
                                        @else
                                            <span class="font-semibold text-neutral-500 block">Guest (No phone)</span>
                                        @endif
                                        <span class="text-[10px] text-neutral-400 block">{{ $abandoned->traffic_source }} • {{ $abandoned->reached_checkout_at?->diffForHumans() }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-[11px]">
                                        @if(!empty($abandoned->cart_items_json))
                                            {{ collect($abandoned->cart_items_json)->map(fn ($i) => ($i['title'] ?? 'Bag') . ' × ' . ($i['quantity'] ?? 1))->implode(', ') }}
                                        @else
                                            Checkout visit
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap space-y-1">
                                        <div class="font-bold text-red-700">৳ {{ number_format((float) $abandoned->cart_subtotal, 0) }}</div>
                                        @if($abandoned->customer_phone)
                                            <a href="tel:{{ $abandoned->customer_phone }}" class="inline-block px-2 py-0.5 bg-[#1c1c1c] text-white text-[10px] font-bold uppercase rounded-xs hover:bg-black">
                                                📞 Call
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-8 text-center text-neutral-400 text-xs">
                                        No abandoned checkouts recorded yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="xl:col-span-7 bg-white rounded-xl border border-neutral-200/90 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-neutral-200 flex justify-between items-center">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900 font-sans">
                            RECENT CUSTOMER ORDERS
                        </h3>
                        <p class="text-[11px] text-neutral-500">Latest confirmed orders across Bangladesh</p>
                    </div>
                    <a href="{{ route('admin.orders.index') }}" class="text-xs text-[#c9a66b] font-bold uppercase hover:underline">
                        View All →
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-neutral-700">
                        <thead class="bg-neutral-50 border-b border-neutral-200 uppercase font-bold text-neutral-500 text-[10px] tracking-wider">
                            <tr>
                                <th class="py-3 px-4">Order ID</th>
                                <th class="py-3 px-4">Customer</th>
                                <th class="py-3 px-4">Total</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4">Date</th>
                                <th class="py-3 px-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            @forelse($recentOrders as $order)
                                <tr class="hover:bg-neutral-50 transition">
                                    <td class="py-3.5 px-4 font-bold text-neutral-900">#{{ $order->order_number }}</td>
                                    <td class="py-3.5 px-4">
                                        <span class="font-semibold text-neutral-900 block">{{ $order->customer_name }}</span>
                                        <span class="text-[10px] text-neutral-400">{{ $order->customer_phone }}</span>
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-neutral-900 whitespace-nowrap">৳ {{ number_format($order->total, 0) }}</td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2.5 py-0.5 text-[10px] font-bold uppercase rounded-full border {{ $order->status_badge_class }}">
                                            {{ $order->order_status }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-[11px] text-neutral-500 whitespace-nowrap">{{ $order->created_at->format('M d, h:i A') }}</td>
                                    <td class="py-3.5 px-4 text-right space-x-2 whitespace-nowrap">
                                        <a href="{{ route('admin.orders.show', $order->id) }}" class="text-xs font-bold text-[#1c1c1c] hover:text-[#c9a66b] uppercase">Manage</a>
                                        <a href="{{ route('admin.orders.invoice', $order->id) }}" target="_blank" class="text-xs font-bold text-neutral-400 hover:text-black uppercase">Invoice</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-neutral-400">No orders recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    Chart.defaults.font.family = "'Inter', 'Jost', sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#737373';

    // 1. Revenue, Visitors & Google SEO Combo Chart
    const trendCanvas = document.getElementById('dashboardTrendChart');
    if (trendCanvas) {
        const ctx = trendCanvas.getContext('2d');
        const darkGrad = ctx.createLinearGradient(0, 0, 0, 260);
        darkGrad.addColorStop(0, 'rgba(28, 28, 28, 0.18)');
        darkGrad.addColorStop(1, 'rgba(28, 28, 28, 0.0)');

        new Chart(trendCanvas, {
            data: {
                labels: @json($series['labels']),
                datasets: [
                    {
                        type: 'bar',
                        label: 'Revenue (৳)',
                        data: @json($series['revenue']),
                        backgroundColor: 'rgba(201, 166, 107, 0.35)',
                        borderColor: '#c9a66b',
                        borderWidth: 1.5,
                        borderRadius: 6,
                        yAxisID: 'yRevenue',
                        order: 3,
                    },
                    {
                        type: 'line',
                        label: 'Total Visitors',
                        data: @json($series['visitors']),
                        borderColor: '#1c1c1c',
                        backgroundColor: darkGrad,
                        borderWidth: 2.5,
                        tension: 0.35,
                        fill: true,
                        pointRadius: 3.5,
                        pointBackgroundColor: '#1c1c1c',
                        yAxisID: 'yCount',
                        order: 1,
                    },
                    {
                        type: 'line',
                        label: 'Google Search Clicks',
                        data: @json($series['google_visitors']),
                        borderColor: '#2563eb',
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        borderDash: [4, 4],
                        tension: 0.35,
                        pointRadius: 3,
                        pointBackgroundColor: '#2563eb',
                        yAxisID: 'yCount',
                        order: 2,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top', align: 'end', labels: { usePointStyle: true, boxWidth: 8, padding: 14 } }
                },
                scales: {
                    x: { grid: { display: false } },
                    yCount: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true,
                        suggestedMax: 5,
                        ticks: { precision: 0 },
                        grid: { color: 'rgba(0,0,0,0.05)' }
                    },
                    yRevenue: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        suggestedMax: 1000,
                        grid: { drawOnChartArea: false },
                        ticks: { callback: v => '৳' + Number(v).toLocaleString() }
                    }
                }
            }
        });
    }

    // 2. Order Status Breakdown Doughnut
    const statusCanvas = document.getElementById('dashboardOrderStatusChart');
    if (statusCanvas) {
        const statusValues = @json($orderStatusChart['values']);
        const hasOrders = statusValues.some(v => v > 0);
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: hasOrders ? @json($orderStatusChart['labels']) : ['No Orders Yet'],
                datasets: [{
                    data: hasOrders ? statusValues : [1],
                    backgroundColor: hasOrders ? @json($orderStatusChart['colors']) : ['#e5e7eb'],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: { legend: { display: false } }
            }
        });
    }

    // 3. Conversion Funnel Horizontal Bar Chart
    const funnelCanvas = document.getElementById('dashboardFunnelChart');
    if (funnelCanvas) {
        new Chart(funnelCanvas, {
            type: 'bar',
            data: {
                labels: ['Visited Site', 'Viewed Bag', 'Added to Cart', 'Reached Checkout', 'Purchased'],
                datasets: [{
                    label: 'Sessions',
                    data: [
                        {{ $funnel['visitors'] }},
                        {{ $funnel['product_views'] }},
                        {{ $funnel['add_to_cart'] }},
                        {{ $funnel['checkout_reached'] }},
                        {{ $funnel['purchased'] }}
                    ],
                    backgroundColor: ['#1c1c1c', '#4f46e5', '#d97706', '#ea580c', '#10b981'],
                    borderRadius: 8,
                    barThickness: 22
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, suggestedMax: 5, ticks: { precision: 0 }, grid: { color: 'rgba(0,0,0,0.05)' } },
                    y: { grid: { display: false } }
                }
            }
        });
    }

    // 4. Traffic Sources Doughnut Chart
    const sourcesCanvas = document.getElementById('dashboardSourcesChart');
    if (sourcesCanvas) {
        const srcLabels = @json(array_column($trafficSources, 'source'));
        const srcValues = @json(array_column($trafficSources, 'visits'));
        const hasTraffic = srcValues.length > 0 && srcValues.some(v => v > 0);
        const palette = ['#2563eb', '#1c1c1c', '#c9a66b', '#10b981', '#8b5cf6', '#f59e0b'];

        new Chart(sourcesCanvas, {
            type: 'doughnut',
            data: {
                labels: hasTraffic ? srcLabels : ['Awaiting Visitors'],
                datasets: [{
                    data: hasTraffic ? srcValues : [1],
                    backgroundColor: hasTraffic ? srcLabels.map((_, idx) => palette[idx % palette.length]) : ['#e5e7eb'],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: { legend: { display: false } }
            }
        });
    }

    // 5. Bag Catalog by Category Bar Chart
    const categoryCanvas = document.getElementById('dashboardCategoryChart');
    if (categoryCanvas) {
        new Chart(categoryCanvas, {
            type: 'bar',
            data: {
                labels: @json($categoryChart['labels']),
                datasets: [{
                    label: 'Active Bags',
                    data: @json($categoryChart['values']),
                    backgroundColor: ['#1c1c1c', '#c9a66b', '#334155', '#b48a4e', '#475569', '#d4b47e'],
                    borderRadius: 8,
                    maxBarThickness: 42
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, suggestedMax: 5, ticks: { precision: 0 }, grid: { color: 'rgba(0,0,0,0.05)' } }
                }
            }
        });
    }
});
</script>
@endpush
