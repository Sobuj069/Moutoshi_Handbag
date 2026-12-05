@extends('admin.layouts.admin')

@section('title', 'Admin Dashboard')
@section('header_title', 'Analytics & Store Overview')

@section('content')

    @php
        $funnel = $analytics['funnel'];
        $seoStatus = $analytics['seo_status'];
        $series = $analytics['daily_series'];
        $trafficSources = $analytics['traffic_sources'];
    @endphp

    <div class="space-y-6">

        <!-- Executive Header Bar -->
        <div class="bg-gradient-to-r from-[#1c1c1c] via-[#262626] to-[#1c1c1c] text-white rounded-lg p-5 sm:p-6 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#c9a66b]">Live Store Intelligence</span>
                </div>
                <h2 class="text-lg sm:text-xl font-extrabold tracking-wide font-sans">
                    Moutoshi Handbag Performance &amp; SEO Insights
                </h2>
                <p class="text-xs text-neutral-300 mt-0.5">
                    Today: <strong class="text-white">৳ {{ number_format($todaySales, 0) }}</strong> from <strong class="text-white">{{ $todayOrders }}</strong> order(s) • 7-Day Revenue: <strong class="text-[#c9a66b]">৳ {{ number_format($weekSales, 0) }}</strong>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.products.create') }}" class="px-4 py-2.5 bg-[#c9a66b] text-white text-xs font-bold uppercase tracking-wider rounded-md hover:bg-[#b8955a] transition shadow-xs">
                    + Add Product
                </a>
                <a href="{{ route('admin.analytics.index') }}" class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white text-xs font-bold uppercase tracking-wider rounded-md transition border border-white/15">
                    Full Funnel Report
                </a>
                <a href="{{ route('admin.seo.index') }}" class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white text-xs font-bold uppercase tracking-wider rounded-md transition border border-white/15">
                    SEO Manager
                </a>
                <a href="{{ route('admin.orders.index') }}" class="px-4 py-2.5 bg-white text-[#1c1c1c] text-xs font-bold uppercase tracking-wider rounded-md hover:bg-neutral-100 transition">
                    Orders ({{ $pendingOrders }} Pending)
                </a>
            </div>
        </div>

        <!-- 4 Modern KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            <!-- Total Sales -->
            <div class="bg-white rounded-lg border border-neutral-200/90 p-5 shadow-2xs hover:shadow-sm transition">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-400">Total Revenue</span>
                        <div class="text-2xl font-extrabold text-neutral-900 mt-1">৳ {{ number_format($totalSales, 0) }}</div>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
                <div class="mt-3 pt-3 border-t border-neutral-100 flex items-center justify-between text-[11px]">
                    <span class="text-neutral-500">{{ $totalOrders }} lifetime orders</span>
                    <span class="font-bold text-emerald-600">{{ $totalProducts }} live bags</span>
                </div>
            </div>

            <!-- 7-Day Visitors & Google Search -->
            <div class="bg-white rounded-lg border border-neutral-200/90 p-5 shadow-2xs hover:shadow-sm transition">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-400">Visitors (7 Days)</span>
                        <div class="text-2xl font-extrabold text-neutral-900 mt-1">{{ number_format($funnel['visitors']) }}</div>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </div>
                </div>
                <div class="mt-3 pt-3 border-t border-neutral-100 flex items-center justify-between text-[11px]">
                    <span class="text-blue-700 font-bold">Google SEO: {{ $analytics['google_visitors'] }}</span>
                    <span class="text-neutral-500">{{ $funnel['page_views'] }} views</span>
                </div>
            </div>

            <!-- Product Interest & Cart Adds -->
            <div class="bg-white rounded-lg border border-neutral-200/90 p-5 shadow-2xs hover:shadow-sm transition">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-400">Product Views → Cart</span>
                        <div class="text-2xl font-extrabold text-neutral-900 mt-1">{{ $funnel['product_views'] }} <span class="text-base font-bold text-neutral-400">→</span> {{ $funnel['add_to_cart'] }}</div>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-amber-50 text-[#c9a66b] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    </div>
                </div>
                <div class="mt-3 pt-3 border-t border-neutral-100 flex items-center justify-between text-[11px]">
                    <span class="text-amber-700 font-semibold">{{ $funnel['abandoned_carts'] }} left in cart</span>
                    <span class="text-neutral-500 font-semibold">Conv: {{ $funnel['overall_conversion_rate'] }}%</span>
                </div>
            </div>

            <!-- Abandoned Checkouts -->
            <div class="bg-white rounded-lg border border-red-200/80 p-5 shadow-2xs hover:shadow-sm transition">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-red-600">Abandoned Checkouts</span>
                        <div class="text-2xl font-extrabold text-red-700 mt-1">{{ $funnel['abandoned_checkouts'] }}</div>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                </div>
                <div class="mt-3 pt-3 border-t border-red-100 flex items-center justify-between text-[11px]">
                    <span class="text-red-600 font-bold">৳ {{ number_format($funnel['abandoned_checkout_value'], 0) }} missed</span>
                    <span class="text-neutral-500">Drop: {{ $funnel['checkout_drop_rate'] }}%</span>
                </div>
            </div>
        </div>

        <!-- Charts Row 1: Traffic & Revenue Trend + Traffic Sources Doughnut -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- 7-Day Revenue & Visitors Combo Chart -->
            <div class="lg:col-span-8 bg-white rounded-lg border border-neutral-200/90 p-5 sm:p-6 shadow-2xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 mb-4 border-b border-neutral-100">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900">
                            7-DAY TRAFFIC, GOOGLE SEO &amp; REVENUE TREND
                        </h3>
                        <p class="text-[11px] text-neutral-500">Daily storefront visitors &amp; Google clicks compared against sales revenue (৳)</p>
                    </div>
                    <span class="text-[10px] font-bold uppercase px-2.5 py-1 bg-neutral-100 text-neutral-700 rounded-full w-fit">Last 7 Days</span>
                </div>
                <div class="relative h-72 w-full">
                    <canvas id="dashboardTrendChart"></canvas>
                </div>
            </div>

            <!-- Traffic Sources Doughnut Chart -->
            <div class="lg:col-span-4 bg-white rounded-lg border border-neutral-200/90 p-5 sm:p-6 shadow-2xs flex flex-col justify-between">
                <div class="pb-3 mb-3 border-b border-neutral-100">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900">
                        TRAFFIC SOURCES (7D)
                    </h3>
                    <p class="text-[11px] text-neutral-500">Where customers discover your bags</p>
                </div>
                <div class="relative h-52 w-full flex items-center justify-center">
                    @if(count($trafficSources) > 0)
                        <canvas id="dashboardSourcesChart"></canvas>
                    @else
                        <div class="text-center text-xs text-neutral-400">
                            <p class="font-semibold">No visitor data yet</p>
                            <p class="text-[11px] mt-1">Traffic sources will appear automatically as shoppers visit.</p>
                        </div>
                    @endif
                </div>
                <div class="pt-3 mt-3 border-t border-neutral-100 space-y-1.5 text-xs">
                    @foreach(array_slice($trafficSources, 0, 4) as $src)
                        <div class="flex items-center justify-between">
                            <span class="text-neutral-700 font-medium">{{ $src['source'] }}</span>
                            <span class="font-bold text-neutral-900">{{ $src['visits'] }} <span class="text-[10px] text-neutral-400 font-normal">({{ $src['orders'] }} orders)</span></span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Charts Row 2: 7-Day Customer Journey Funnel Chart + SEO Readiness & Top Searches -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Funnel Bar Chart -->
            <div class="lg:col-span-7 bg-white rounded-lg border border-neutral-200/90 p-5 sm:p-6 shadow-2xs">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-neutral-100">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900">
                            7-DAY CUSTOMER JOURNEY FUNNEL
                        </h3>
                        <p class="text-[11px] text-neutral-500">Where shoppers drop off between visiting and ordering</p>
                    </div>
                    <a href="{{ route('admin.analytics.index') }}" class="text-[11px] font-bold text-[#c9a66b] hover:underline uppercase">
                        Details →
                    </a>
                </div>
                <div class="relative h-64 w-full">
                    <canvas id="dashboardFunnelChart"></canvas>
                </div>
            </div>

            <!-- SEO Health & Top Store Searches -->
            <div class="lg:col-span-5 bg-white rounded-lg border border-neutral-200/90 p-5 sm:p-6 shadow-2xs flex flex-col justify-between space-y-5">
                <div>
                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-neutral-100">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900">SEO HEALTH &amp; SEARCH TERMS</h3>
                        <a href="{{ route('admin.seo.index') }}" class="text-[11px] font-bold text-[#c9a66b] hover:underline uppercase">Manage →</a>
                    </div>

                    <div class="space-y-3 text-xs">
                        @php
                            $prodSeoPct = $seoStatus['active_products'] > 0 ? round(($seoStatus['products_with_seo'] / $seoStatus['active_products']) * 100) : 0;
                            $catSeoPct = $seoStatus['total_categories'] > 0 ? round(($seoStatus['categories_with_seo'] / $seoStatus['total_categories']) * 100) : 0;
                        @endphp
                        <div>
                            <div class="flex justify-between mb-1">
                                <span class="text-neutral-600 font-medium">Product SEO Coverage</span>
                                <span class="font-bold text-neutral-900">{{ $seoStatus['products_with_seo'] }}/{{ $seoStatus['active_products'] }} ({{ $prodSeoPct }}%)</span>
                            </div>
                            <div class="w-full h-2 bg-neutral-100 rounded-full overflow-hidden">
                                <div class="h-full bg-[#c9a66b] rounded-full" style="width: {{ $prodSeoPct }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between mb-1">
                                <span class="text-neutral-600 font-medium">Category SEO Coverage</span>
                                <span class="font-bold text-neutral-900">{{ $seoStatus['categories_with_seo'] }}/{{ $seoStatus['total_categories'] }} ({{ $catSeoPct }}%)</span>
                            </div>
                            <div class="w-full h-2 bg-neutral-100 rounded-full overflow-hidden">
                                <div class="h-full bg-neutral-900 rounded-full" style="width: {{ $catSeoPct }}%"></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-2">
                            <div class="p-2.5 rounded-md border {{ $seoStatus['google_verified'] ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-200 text-amber-800' }}">
                                <span class="text-[10px] font-bold uppercase block">Search Console</span>
                                <span class="font-bold">{{ $seoStatus['google_verified'] ? '✓ Verified' : '⚠ Not Set' }}</span>
                            </div>
                            <div class="p-2.5 rounded-md border {{ $seoStatus['ga4_configured'] ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-neutral-50 border-neutral-200 text-neutral-700' }}">
                                <span class="text-[10px] font-bold uppercase block">GA4 &amp; Pixel</span>
                                <span class="font-bold">{{ $seoStatus['ga4_configured'] ? 'GA4 ✓' : 'GA4 —' }} / {{ $seoStatus['pixel_configured'] ? 'Pixel ✓' : 'Pixel —' }}</span>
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

        <!-- Row 3: Abandoned Checkouts + Recent Orders -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <!-- Abandoned Checkouts -->
            <div class="xl:col-span-5 bg-white rounded-lg border border-neutral-200/90 shadow-2xs overflow-hidden">
                <div class="px-5 py-4 bg-red-50/60 border-b border-red-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-red-900">
                            Abandoned Checkouts (Checkout গিয়াছে কিন্তু কেনেনি)
                        </h3>
                        <p class="text-[11px] text-red-700">Shoppers who opened checkout without placing an order</p>
                    </div>
                    <a href="{{ route('admin.analytics.index') }}#abandoned-checkouts" class="text-[11px] font-bold text-red-700 hover:underline uppercase shrink-0">
                        View All →
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-neutral-700">
                        <thead class="bg-neutral-50 border-b border-neutral-200 text-[10px] uppercase font-bold text-neutral-500">
                            <tr>
                                <th class="py-2.5 px-4">Time &amp; Source</th>
                                <th class="py-2.5 px-4">Bags Left</th>
                                <th class="py-2.5 px-4 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            @forelse($analytics['abandoned_checkout_sessions']->take(5) as $abandoned)
                                <tr class="hover:bg-neutral-50 transition">
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <span class="font-bold text-neutral-900 block">{{ $abandoned->traffic_source }}</span>
                                        <span class="text-[10px] text-neutral-400">{{ $abandoned->reached_checkout_at?->diffForHumans() }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-[11px]">
                                        @if(!empty($abandoned->cart_items_json))
                                            {{ collect($abandoned->cart_items_json)->map(fn ($i) => ($i['title'] ?? 'Bag') . ' × ' . ($i['quantity'] ?? 1))->implode(', ') }}
                                        @else
                                            Checkout visit
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-right font-bold text-red-700 whitespace-nowrap">
                                        ৳ {{ number_format((float) $abandoned->cart_subtotal, 0) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-8 text-center text-neutral-400 text-xs">
                                        No abandoned checkouts in the last 7 days.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Customer Orders -->
            <div class="xl:col-span-7 bg-white rounded-lg border border-neutral-200/90 shadow-2xs overflow-hidden">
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
                                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-full border {{ $order->status_badge_class }}">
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

    // 1. 7-Day Traffic, Google SEO & Revenue Combo Chart
    const trendCanvas = document.getElementById('dashboardTrendChart');
    if (trendCanvas) {
        new Chart(trendCanvas, {
            data: {
                labels: @json($series['labels']),
                datasets: [
                    {
                        type: 'bar',
                        label: 'Revenue (৳)',
                        data: @json($series['revenue']),
                        backgroundColor: 'rgba(201, 166, 107, 0.25)',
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
                        backgroundColor: 'rgba(28, 28, 28, 0.08)',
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
                    legend: { position: 'top', align: 'end', labels: { usePointStyle: true, boxWidth: 8 } }
                },
                scales: {
                    x: { grid: { display: false } },
                    yCount: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: 'rgba(0,0,0,0.05)' }
                    },
                    yRevenue: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        grid: { drawOnChartArea: false },
                        ticks: { callback: v => '৳' + Number(v).toLocaleString() }
                    }
                }
            }
        });
    }

    // 2. Traffic Sources Doughnut Chart
    const sourcesCanvas = document.getElementById('dashboardSourcesChart');
    if (sourcesCanvas) {
        const srcLabels = @json(array_column($trafficSources, 'source'));
        const srcValues = @json(array_column($trafficSources, 'visits'));
        const palette = ['#2563eb', '#1c1c1c', '#c9a66b', '#10b981', '#8b5cf6', '#f59e0b'];

        new Chart(sourcesCanvas, {
            type: 'doughnut',
            data: {
                labels: srcLabels,
                datasets: [{
                    data: srcValues,
                    backgroundColor: srcLabels.map((_, idx) => palette[idx % palette.length]),
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: { display: false }
                }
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
                    borderRadius: 6,
                    barThickness: 22
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(0,0,0,0.05)' } },
                    y: { grid: { display: false } }
                }
            }
        });
    }
});
</script>
@endpush
