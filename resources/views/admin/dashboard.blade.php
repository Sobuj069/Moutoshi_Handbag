@extends('admin.layouts.admin')

@section('title', 'Admin Dashboard')
@section('header_title', 'Analytics & Overview')

@section('content')

    @php
        $funnel = $analytics['funnel'];
        $seoStatus = $analytics['seo_status'];
    @endphp

    <!-- Core Store Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white p-6 border border-neutral-200 shadow-2xs rounded-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-neutral-400 block mb-1">TOTAL SALES REVENUE</span>
            <div class="text-2xl font-extrabold text-neutral-900 font-sans">
                ৳ {{ number_format($totalSales, 0) }}
            </div>
            <span class="text-[11px] text-green-600 font-semibold mt-2 block">✓ Active store turnover</span>
        </div>

        <div class="bg-white p-6 border border-neutral-200 shadow-2xs rounded-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-neutral-400 block mb-1">TOTAL ORDERS</span>
            <div class="text-2xl font-extrabold text-neutral-900 font-sans">
                {{ $totalOrders }}
            </div>
            <span class="text-[11px] text-neutral-500 font-medium mt-2 block">Lifetime recorded orders</span>
        </div>

        <div class="bg-white p-6 border border-neutral-200 shadow-2xs rounded-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-neutral-400 block mb-1">PENDING ORDERS</span>
            <div class="text-2xl font-extrabold text-amber-600 font-sans">
                {{ $pendingOrders }}
            </div>
            <span class="text-[11px] text-amber-600 font-semibold mt-2 block">Requires call verification</span>
        </div>

        <div class="bg-white p-6 border border-neutral-200 shadow-2xs rounded-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-neutral-400 block mb-1">LIVE PRODUCTS</span>
            <div class="text-2xl font-extrabold text-neutral-900 font-sans">
                {{ $totalProducts }}
            </div>
            <span class="text-[11px] text-neutral-500 font-medium mt-2 block">Catalog bag items</span>
        </div>
    </div>

    <!-- Live 7-Day Customer Funnel & SEO Traffic Widget -->
    <div class="bg-white border border-neutral-200 rounded-xs shadow-2xs p-6 mb-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-neutral-200">
            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900 font-sans">
                    7-DAY CUSTOMER JOURNEY, SEO TRAFFIC &amp; DROP-OFFS
                </h3>
                <p class="text-[11px] text-neutral-500 mt-0.5">
                    Live first-party tracking: Visitors → Product Clicks → Cart Adds → Reached Checkout → Purchased
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.analytics.index') }}" class="px-4 py-2 bg-[#1c1c1c] text-white text-[11px] font-bold uppercase tracking-wider hover:bg-black transition">
                    Full Funnel &amp; Abandoned Report →
                </a>
                <a href="{{ route('admin.seo.index') }}" class="px-4 py-2 border border-neutral-300 text-neutral-800 text-[11px] font-bold uppercase tracking-wider hover:border-black transition">
                    SEO Manager
                </a>
            </div>
        </div>

        <!-- 5-Step Funnel Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            <div class="p-4 bg-neutral-50 border border-neutral-200 rounded-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500 block">Visitors (7d)</span>
                <span class="text-xl font-extrabold text-neutral-900 mt-1 block">{{ $funnel['visitors'] }}</span>
                <span class="text-[10px] text-neutral-500 mt-1 block">{{ $funnel['page_views'] }} page views</span>
            </div>

            <div class="p-4 bg-blue-50/70 border border-blue-200 rounded-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-blue-700 block">From Google SEO</span>
                <span class="text-xl font-extrabold text-blue-900 mt-1 block">{{ $analytics['google_visitors'] }}</span>
                <span class="text-[10px] text-blue-700 mt-1 block">Facebook: {{ $analytics['facebook_visitors'] }}</span>
            </div>

            <div class="p-4 bg-neutral-50 border border-neutral-200 rounded-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500 block">Viewed Product</span>
                <span class="text-xl font-extrabold text-neutral-900 mt-1 block">{{ $funnel['product_views'] }}</span>
                <span class="text-[10px] text-neutral-500 mt-1 block">Clicked product page</span>
            </div>

            <div class="p-4 bg-neutral-50 border border-neutral-200 rounded-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500 block">Added to Cart</span>
                <span class="text-xl font-extrabold text-neutral-900 mt-1 block">{{ $funnel['add_to_cart'] }}</span>
                <span class="text-[10px] text-neutral-500 mt-1 block">{{ $funnel['abandoned_carts'] }} left in cart</span>
            </div>

            <div class="p-4 bg-red-50 border border-red-200 rounded-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-red-700 block">Checkout Drop-off</span>
                <span class="text-xl font-extrabold text-red-700 mt-1 block">{{ $funnel['abandoned_checkouts'] }}</span>
                <span class="text-[10px] text-red-600 mt-1 block">৳ {{ number_format($funnel['abandoned_checkout_value'], 0) }} unpurchased</span>
            </div>

            <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 block">Purchased (7d)</span>
                <span class="text-xl font-extrabold text-emerald-800 mt-1 block">{{ $funnel['purchased'] }}</span>
                <span class="text-[10px] text-emerald-700 mt-1 block">{{ $funnel['overall_conversion_rate'] }}% conversion</span>
            </div>
        </div>

        <!-- SEO Setup Status Pills + Latest Abandoned Checkouts -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 pt-2">
            <!-- SEO Checklist Status -->
            <div class="p-4 bg-[#faf9f7] border border-neutral-200 rounded-xs space-y-2.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-900 block">SEO Setup Status</span>
                <div class="space-y-1.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-neutral-600">Product SEO Tags</span>
                        <span class="font-bold">{{ $seoStatus['products_with_seo'] }} / {{ $seoStatus['active_products'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-neutral-600">Category SEO Tags</span>
                        <span class="font-bold">{{ $seoStatus['categories_with_seo'] }} / {{ $seoStatus['total_categories'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-neutral-600">Google Search Console</span>
                        <span class="font-bold {{ $seoStatus['google_verified'] ? 'text-green-700' : 'text-amber-700' }}">
                            {{ $seoStatus['google_verified'] ? '✓ Tag Added' : '⚠ Pending' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-neutral-600">GA4 / Meta Pixel</span>
                        <span class="font-bold">{{ $seoStatus['ga4_configured'] ? 'GA4 ✓' : 'GA4 —' }} | {{ $seoStatus['pixel_configured'] ? 'Pixel ✓' : 'Pixel —' }}</span>
                    </div>
                </div>
                <div class="pt-2 border-t border-neutral-200 flex flex-wrap gap-2 text-[10px] font-bold uppercase">
                    <a href="https://search.google.com/search-console" target="_blank" rel="noopener noreferrer" class="text-blue-700 hover:underline">
                        Open Search Console ↗
                    </a>
                    <span class="text-neutral-300">|</span>
                    <a href="{{ $seoStatus['sitemap_url'] }}" target="_blank" class="text-neutral-700 hover:underline">
                        View Sitemap ↗
                    </a>
                </div>
            </div>

            <!-- Abandoned Checkouts Preview -->
            <div class="lg:col-span-2 border border-neutral-200 rounded-xs overflow-hidden">
                <div class="px-4 py-3 bg-neutral-50 border-b border-neutral-200 flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-900">
                        Recent Abandoned Checkouts (Checkout গিয়াছে কিন্তু কেনেনি)
                    </span>
                    <a href="{{ route('admin.analytics.index') }}#abandoned-checkouts" class="text-[11px] font-bold text-[#c9a66b] hover:underline uppercase">
                        View Details →
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-neutral-700">
                        <thead class="bg-white border-b border-neutral-200 text-[10px] uppercase font-bold text-neutral-500">
                            <tr>
                                <th class="py-2.5 px-4">Time</th>
                                <th class="py-2.5 px-4">Source</th>
                                <th class="py-2.5 px-4">Items Left in Checkout</th>
                                <th class="py-2.5 px-4 text-right">Value</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            @forelse($analytics['abandoned_checkout_sessions']->take(4) as $abandoned)
                                <tr>
                                    <td class="py-2.5 px-4 text-[11px] text-neutral-500 whitespace-nowrap">
                                        {{ $abandoned->reached_checkout_at?->diffForHumans() }}
                                    </td>
                                    <td class="py-2.5 px-4">
                                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase bg-neutral-100 text-neutral-800 rounded-xs">
                                            {{ $abandoned->traffic_source }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-4 text-[11px]">
                                        @if(!empty($abandoned->cart_items_json))
                                            {{ collect($abandoned->cart_items_json)->map(fn ($i) => ($i['title'] ?? 'Bag') . ' × ' . ($i['quantity'] ?? 1))->implode(', ') }}
                                        @else
                                            Checkout visit
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-4 text-right font-bold text-neutral-900 whitespace-nowrap">
                                        ৳ {{ number_format((float) $abandoned->cart_subtotal, 0) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-neutral-400 text-xs">
                                        No abandoned checkouts recorded in the last 7 days.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions Banner -->
    <div class="bg-[#1c1c1c] text-white p-6 rounded-xs mb-8 flex flex-col sm:flex-row items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-bold uppercase tracking-wider font-sans">STORE MANAGEMENT SHORTCUTS</h3>
            <p class="text-xs text-neutral-400 mt-0.5">Quickly create new products or process incoming customer orders</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.products.create') }}" class="px-5 py-2.5 bg-[#c9a66b] text-white text-xs font-bold uppercase tracking-wider hover:bg-[#b08f57] transition">
                + ADD NEW PRODUCT
            </a>
            <a href="{{ route('admin.orders.index') }}" class="px-5 py-2.5 bg-neutral-800 text-white text-xs font-bold uppercase tracking-wider hover:bg-neutral-700 transition">
                VIEW ALL ORDERS
            </a>
        </div>
    </div>

    <!-- Recent Orders Table -->
    <div class="bg-white border border-neutral-200 rounded-xs shadow-2xs overflow-hidden">
        <div class="p-6 border-b border-neutral-200 flex justify-between items-center">
            <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900 font-sans">
                RECENT CUSTOMER ORDERS
            </h3>
            <a href="{{ route('admin.orders.index') }}" class="text-xs text-[#c9a66b] font-bold uppercase hover:underline">
                View All →
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-neutral-700">
                <thead class="bg-neutral-50 border-b border-neutral-200 uppercase font-bold text-neutral-500 tracking-wider">
                    <tr>
                        <th class="py-3 px-6">Order ID</th>
                        <th class="py-3 px-6">Customer</th>
                        <th class="py-3 px-6">Phone</th>
                        <th class="py-3 px-6">Total</th>
                        <th class="py-3 px-6">Status</th>
                        <th class="py-3 px-6">Date</th>
                        <th class="py-3 px-6 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse($recentOrders as $order)
                        <tr class="hover:bg-neutral-50 transition">
                            <td class="py-4 px-6 font-bold text-neutral-900">#{{ $order->order_number }}</td>
                            <td class="py-4 px-6 font-medium">{{ $order->customer_name }}</td>
                            <td class="py-4 px-6">{{ $order->customer_phone }}</td>
                            <td class="py-4 px-6 font-bold text-neutral-900">৳ {{ number_format($order->total, 0) }}</td>
                            <td class="py-4 px-6">
                                <span class="px-2.5 py-1 text-[10px] font-bold uppercase rounded-sm border {{ $order->status_badge_class }}">
                                    {{ $order->order_status }}
                                </span>
                            </td>
                            <td class="py-4 px-6 text-neutral-500">{{ $order->created_at->format('M d, Y h:i A') }}</td>
                            <td class="py-4 px-6 text-right space-x-2">
                                <a href="{{ route('admin.orders.show', $order->id) }}" class="text-xs font-bold text-[#1c1c1c] hover:underline uppercase">
                                    Manage
                                </a>
                                <a href="{{ route('admin.orders.invoice', $order->id) }}" target="_blank" class="text-xs font-bold text-neutral-500 hover:underline uppercase">
                                    Invoice
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-neutral-400">No orders recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection
