@extends('admin.layouts.admin')

@section('title', 'Traffic, SEO & Funnel Analytics')
@section('header_title', 'Customer Funnel, SEO Traffic & Abandoned Checkouts')

@section('content')

    @php
        $funnel = $report['funnel'];
        $seoStatus = $report['seo_status'];
        $series = $report['daily_series'];
        $trafficSources = $report['traffic_sources'];
        $devices = $report['device_breakdown'];
        $maxFunnel = max(1, $funnel['visitors']);
    @endphp

    <div class="space-y-6">

        <!-- Filter Bar & Quick Links -->
        <div class="bg-white border border-neutral-200 p-4 rounded-lg shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-xs font-bold uppercase tracking-wider text-neutral-500 mr-1">Timeframe:</span>
                @foreach(['today' => 'Today', '7d' => 'Last 7 Days', '30d' => 'Last 30 Days', 'all' => 'All Time'] as $key => $label)
                    <a href="{{ route('admin.analytics.index', ['range' => $key]) }}"
                       class="px-3.5 py-1.5 text-xs font-bold uppercase tracking-wider border rounded-md transition {{ $range === $key ? 'bg-[#1c1c1c] text-white border-[#1c1c1c]' : 'bg-white text-neutral-700 border-neutral-300 hover:border-black' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="flex items-center gap-3 flex-wrap text-xs font-semibold">
                @if(($report['filtered_noise_count'] ?? 0) > 0)
                    <form action="{{ route('admin.analytics.cleanup') }}" method="POST"
                          onsubmit="return confirm('Permanently delete {{ $report['filtered_noise_count'] }} detected bot & duplicate sessions from the database? Real customer visits and orders will not be touched.');">
                        @csrf
                        <button type="submit"
                                class="px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-md text-xs font-semibold transition cursor-pointer whitespace-nowrap">
                            Purge {{ $report['filtered_noise_count'] }} Bot / Duplicate Rows
                        </button>
                    </form>
                @else
                    <form action="{{ route('admin.analytics.cleanup') }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="px-3 py-1.5 bg-neutral-50 hover:bg-neutral-100 text-neutral-600 border border-neutral-200 rounded-md text-xs font-medium transition cursor-pointer whitespace-nowrap">
                            Clean Bot &amp; Duplicate Data
                        </button>
                    </form>
                @endif
                <span class="text-neutral-300 hidden sm:inline">|</span>
                <a href="{{ route('admin.seo.index') }}" class="text-[#c9a66b] hover:underline">SEO Settings</a>
                <span class="text-neutral-300">|</span>
                <a href="https://search.google.com/search-console" target="_blank" rel="noopener noreferrer" class="text-blue-700 hover:underline">
                    Search Console ↗
                </a>
                <span class="text-neutral-300">|</span>
                <a href="https://analytics.google.com" target="_blank" rel="noopener noreferrer" class="text-emerald-700 hover:underline">
                    GA4 ↗
                </a>
            </div>
        </div>

        <!-- Top KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white border border-neutral-200 p-5 rounded-lg shadow-2xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 block">Total Visitors</span>
                <span class="text-2xl font-extrabold text-neutral-900 mt-1 block">{{ $funnel['visitors'] }}</span>
                <span class="text-[11px] text-neutral-500 mt-1 block">{{ $funnel['page_views'] }} total page views</span>
            </div>

            <div class="bg-white border border-blue-200 p-5 rounded-lg shadow-2xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600 block">Google Search Clicks</span>
                <span class="text-2xl font-extrabold text-blue-900 mt-1 block">{{ $report['google_visitors'] }}</span>
                <span class="text-[11px] text-neutral-500 mt-1 block">Organic Google visitors</span>
            </div>

            <div class="bg-white border border-neutral-200 p-5 rounded-lg shadow-2xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 block">Product Views / Cart Adds</span>
                <span class="text-2xl font-extrabold text-neutral-900 mt-1 block">{{ $funnel['product_views'] }} / {{ $funnel['add_to_cart'] }}</span>
                <span class="text-[11px] text-neutral-500 mt-1 block">Sessions viewing &amp; adding bags</span>
            </div>

            <div class="bg-red-50/70 border border-red-200 p-5 rounded-lg shadow-2xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-red-700 block">Abandoned Checkouts</span>
                <span class="text-2xl font-extrabold text-red-700 mt-1 block">{{ $funnel['abandoned_checkouts'] }}</span>
                <span class="text-[11px] text-red-600 mt-1 block">Drop: {{ $funnel['checkout_drop_rate'] }}% (৳ {{ number_format($funnel['abandoned_checkout_value'], 0) }})</span>
            </div>

            <div class="bg-emerald-50/70 border border-emerald-200 p-5 rounded-lg shadow-2xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 block">Purchased Orders</span>
                <span class="text-2xl font-extrabold text-emerald-800 mt-1 block">{{ $funnel['purchased'] }}</span>
                <span class="text-[11px] text-emerald-700 mt-1 block">Store conversion: {{ $funnel['overall_conversion_rate'] }}%</span>
            </div>
        </div>

        <!-- Interactive Charts Row -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Daily Visitors, Orders & Abandoned Checkouts Chart -->
            <div class="lg:col-span-8 bg-white border border-neutral-200 p-6 rounded-lg shadow-2xs">
                <div class="pb-4 mb-4 border-b border-neutral-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900">
                            DAILY VISITORS, ORDERS &amp; ABANDONED CHECKOUTS
                        </h3>
                        <p class="text-[11px] text-neutral-500">Compare incoming visitors against completed purchases &amp; checkout drop-offs</p>
                    </div>
                </div>
                <div class="relative w-full" style="height: 290px;">
                    <canvas id="analyticsDailyChart"></canvas>
                </div>
            </div>

            <!-- Device & Source Doughnut -->
            <div class="lg:col-span-4 bg-white border border-neutral-200 p-6 rounded-lg shadow-2xs flex flex-col justify-between">
                <div class="pb-3 mb-3 border-b border-neutral-100">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900">
                        DEVICE BREAKDOWN
                    </h3>
                    <p class="text-[11px] text-neutral-500">Mobile vs Desktop bag shoppers</p>
                </div>
                <div class="relative w-full flex items-center justify-center" style="height: 200px;">
                    @if(count($devices) > 0)
                        <canvas id="analyticsDeviceChart"></canvas>
                    @else
                        <span class="text-xs text-neutral-400">No device data yet.</span>
                    @endif
                </div>
                <div class="pt-3 mt-3 border-t border-neutral-100 space-y-1.5 text-xs">
                    @foreach($devices as $dev)
                        <div class="flex items-center justify-between">
                            <span class="text-neutral-700 font-medium">{{ $dev['device'] }}</span>
                            <span class="font-bold text-neutral-900">{{ $dev['count'] }} sessions</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Conversion Funnel Chart & Percentages -->
        <div class="bg-white border border-neutral-200 p-6 rounded-lg shadow-2xs space-y-4">
            <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900 pb-3 border-b border-neutral-100">
                1. CONVERSION FUNNEL (ভিজিটর থেকে অর্ডার পর্যন্ত ধাপসমূহ)
            </h3>

            @php
                $steps = [
                    ['label' => '1. Visited Website', 'count' => $funnel['visitors'], 'color' => 'bg-neutral-900'],
                    ['label' => '2. Viewed / Clicked a Product', 'count' => $funnel['product_views'], 'color' => 'bg-indigo-600'],
                    ['label' => '3. Added Product to Cart', 'count' => $funnel['add_to_cart'], 'color' => 'bg-amber-600'],
                    ['label' => '4. Reached Checkout / COD Modal', 'count' => $funnel['checkout_reached'], 'color' => 'bg-orange-600'],
                    ['label' => '5. Completed Order (Purchased)', 'count' => $funnel['purchased'], 'color' => 'bg-emerald-600'],
                ];
            @endphp

            <div class="space-y-3">
                @foreach($steps as $step)
                    @php
                        $pct = round(($step['count'] / $maxFunnel) * 100, 1);
                    @endphp
                    <div>
                        <div class="flex justify-between text-xs font-semibold mb-1">
                            <span class="text-neutral-800">{{ $step['label'] }}</span>
                            <span class="text-neutral-900 font-bold">{{ $step['count'] }} sessions ({{ $pct }}%)</span>
                        </div>
                        <div class="w-full h-3 bg-neutral-100 rounded-full overflow-hidden">
                            <div class="h-full {{ $step['color'] }} rounded-full transition-all" style="width: {{ min(100, $pct) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Abandoned Checkouts & Abandoned Carts -->
        <div id="abandoned-checkouts" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white border border-neutral-200 rounded-lg shadow-2xs overflow-hidden">
                <div class="p-5 bg-red-50/70 border-b border-red-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-red-900">
                            2. ABANDONED CHECKOUTS ({{ $funnel['abandoned_checkouts'] }})
                        </h3>
                        <p class="text-[11px] text-red-700">Checkout পেজ বা Quick COD খুলেছে কিন্তু অর্ডার কনফার্ম করেনি</p>
                    </div>
                    <span class="text-xs font-extrabold text-red-800">৳ {{ number_format($funnel['abandoned_checkout_value'], 0) }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-neutral-700">
                        <thead class="bg-neutral-50 border-b border-neutral-200 text-[10px] uppercase font-bold text-neutral-500">
                            <tr>
                                <th class="py-2.5 px-4">Customer &amp; Contact</th>
                                <th class="py-2.5 px-4">Bags in Checkout</th>
                                <th class="py-2.5 px-4 text-right">Subtotal / Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            @forelse($report['abandoned_checkout_sessions'] as $row)
                                @php
                                    $bagSummary = !empty($row->cart_items_json)
                                        ? collect($row->cart_items_json)->map(fn ($i) => ($i['title'] ?? 'Bag') . ' × ' . ($i['quantity'] ?? 1))->implode(', ')
                                        : 'your bag';
                                    $waText = rawurlencode("Assalamu Alaikum" . ($row->customer_name ? " {$row->customer_name}" : "") . "! Apni Moutoshi Handbag-e {$bagSummary} checkout-e rekhechilen. Order confirm korte help lagle janaben!");
                                @endphp
                                <tr class="hover:bg-neutral-50 align-top">
                                    <td class="py-3 px-4">
                                        @if($row->customer_name || $row->customer_phone || $row->customer_email)
                                            <span class="font-bold text-neutral-900 block">{{ $row->customer_name ?: 'Customer' }}</span>
                                            @if($row->customer_phone)
                                                <a href="tel:{{ $row->customer_phone }}" class="text-xs font-extrabold text-blue-700 hover:underline block">{{ $row->customer_phone }}</a>
                                            @endif
                                            @if($row->customer_email)
                                                <span class="text-[10px] text-neutral-500 block">{{ $row->customer_email }}</span>
                                            @endif
                                            @if($row->delivery_address)
                                                <span class="text-[10px] text-neutral-500 block mt-0.5 line-clamp-2">📍 {{ $row->delivery_address }}</span>
                                            @endif
                                        @else
                                            <span class="font-semibold text-neutral-500 block">Guest (No phone entered)</span>
                                        @endif
                                        <span class="text-[10px] text-neutral-400 block mt-1">
                                            {{ $row->traffic_source }} • {{ strtoupper($row->device_type) }} • {{ $row->reached_checkout_at?->format('M d, h:i A') }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-[11px]">
                                        @if(!empty($row->cart_items_json))
                                            @foreach($row->cart_items_json as $item)
                                                <div>• {{ $item['title'] ?? 'Product' }} ({{ $item['quantity'] ?? 1 }})</div>
                                            @endforeach
                                        @else
                                            <span class="text-neutral-400">Checkout visited</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap space-y-1.5">
                                        <div class="font-extrabold text-red-700">৳ {{ number_format((float) $row->cart_subtotal, 0) }}</div>
                                        @if($row->customer_phone)
                                            <div class="flex items-center justify-end gap-1.5">
                                                <a href="tel:{{ $row->customer_phone }}" class="px-2 py-1 bg-[#1c1c1c] hover:bg-black text-white text-[10px] font-bold uppercase rounded-xs">
                                                    📞 Call
                                                </a>
                                                @if($row->whatsapp_phone)
                                                    <a href="https://wa.me/{{ $row->whatsapp_phone }}?text={{ $waText }}" target="_blank" rel="noopener noreferrer" class="px-2 py-1 bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold uppercase rounded-xs">
                                                        WhatsApp
                                                    </a>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-8 text-center text-neutral-400">No abandoned checkouts in this timeframe.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white border border-neutral-200 rounded-lg shadow-2xs overflow-hidden">
                <div class="p-5 bg-amber-50/70 border-b border-amber-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-amber-900">
                            3. ABANDONED CARTS ({{ $funnel['abandoned_carts'] }})
                        </h3>
                        <p class="text-[11px] text-amber-800">Cart-এ ব্যাগ রেখেছে কিন্তু Checkout-এ যায়নি</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-neutral-700">
                        <thead class="bg-neutral-50 border-b border-neutral-200 text-[10px] uppercase font-bold text-neutral-500">
                            <tr>
                                <th class="py-2.5 px-4">Customer &amp; Contact</th>
                                <th class="py-2.5 px-4">Items in Bag</th>
                                <th class="py-2.5 px-4 text-right">Subtotal / Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            @forelse($report['abandoned_cart_sessions'] as $row)
                                @php
                                    $cartSummary = !empty($row->cart_items_json)
                                        ? collect($row->cart_items_json)->map(fn ($i) => ($i['title'] ?? 'Bag') . ' × ' . ($i['quantity'] ?? 1))->implode(', ')
                                        : 'your bag';
                                    $cartWaText = rawurlencode("Assalamu Alaikum" . ($row->customer_name ? " {$row->customer_name}" : "") . "! Apni Moutoshi Handbag-e {$cartSummary} bag-e add korechilen. Order confirm korte help lagle janaben!");
                                @endphp
                                <tr class="hover:bg-neutral-50 align-top">
                                    <td class="py-3 px-4">
                                        @if($row->customer_name || $row->customer_phone || $row->customer_email)
                                            <span class="font-bold text-neutral-900 block">{{ $row->customer_name ?: 'Cart Visitor' }}</span>
                                            @if($row->customer_phone)
                                                <a href="tel:{{ $row->customer_phone }}" class="text-xs font-extrabold text-blue-700 hover:underline block">{{ $row->customer_phone }}</a>
                                            @endif
                                            @if($row->customer_email)
                                                <span class="text-[10px] text-neutral-500 block">{{ $row->customer_email }}</span>
                                            @endif
                                        @else
                                            <span class="font-semibold text-neutral-500 block">Guest (No phone entered)</span>
                                        @endif
                                        <span class="text-[10px] text-neutral-400 block mt-1">
                                            {{ $row->traffic_source }} • {{ strtoupper($row->device_type) }} • {{ $row->last_activity_at?->format('M d, h:i A') }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-[11px]">
                                        @foreach($row->cart_items_json ?? [] as $item)
                                            <div>• {{ $item['title'] ?? 'Product' }} ({{ $item['quantity'] ?? 1 }})</div>
                                        @endforeach
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap space-y-1.5">
                                        <div class="font-bold text-neutral-900">৳ {{ number_format((float) $row->cart_subtotal, 0) }}</div>
                                        @if($row->customer_phone)
                                            <div class="flex items-center justify-end gap-1.5">
                                                <a href="tel:{{ $row->customer_phone }}" class="px-2 py-1 bg-[#1c1c1c] hover:bg-black text-white text-[10px] font-bold uppercase rounded-xs">
                                                    📞 Call
                                                </a>
                                                @if($row->whatsapp_phone)
                                                    <a href="https://wa.me/{{ $row->whatsapp_phone }}?text={{ $cartWaText }}" target="_blank" rel="noopener noreferrer" class="px-2 py-1 bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold uppercase rounded-xs">
                                                        WhatsApp
                                                    </a>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-8 text-center text-neutral-400">No abandoned carts in this timeframe.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Traffic Sources & Search Keywords -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white border border-neutral-200 rounded-lg shadow-2xs overflow-hidden">
                <div class="p-5 border-b border-neutral-200">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900">
                        4. TRAFFIC SOURCES &amp; SEO ATTRIBUTION (ভিজিটর কোথা থেকে আসছে)
                    </h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-neutral-700">
                        <thead class="bg-neutral-50 border-b border-neutral-200 text-[10px] uppercase font-bold text-neutral-500">
                            <tr>
                                <th class="py-3 px-5">Source</th>
                                <th class="py-3 px-5">Visitors</th>
                                <th class="py-3 px-5">Checkouts</th>
                                <th class="py-3 px-5">Orders</th>
                                <th class="py-3 px-5 text-right">Conversion %</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            @forelse($trafficSources as $src)
                                <tr>
                                    <td class="py-3 px-5 font-bold text-neutral-900">{{ $src['source'] }}</td>
                                    <td class="py-3 px-5">{{ $src['visits'] }}</td>
                                    <td class="py-3 px-5">{{ $src['checkouts'] }}</td>
                                    <td class="py-3 px-5 font-bold text-emerald-700">{{ $src['orders'] }}</td>
                                    <td class="py-3 px-5 text-right font-semibold">{{ $src['conversion_rate'] }}%</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-neutral-400">No traffic recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white border border-neutral-200 rounded-lg shadow-2xs overflow-hidden">
                <div class="p-5 border-b border-neutral-200">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900">
                        5. TOP STORE SEARCH QUERIES
                    </h3>
                </div>
                <div class="p-5 space-y-2.5 text-xs">
                    @forelse($report['top_searches'] as $search)
                        <div class="flex items-center justify-between py-1.5 border-b border-neutral-100">
                            <span class="font-medium text-neutral-800">"{{ $search->search_query }}"</span>
                            <span class="px-2 py-0.5 bg-neutral-100 font-bold text-neutral-900 rounded-md">{{ $search->search_count }}</span>
                        </div>
                    @empty
                        <p class="text-neutral-400 text-center py-4">No store searches recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Most Viewed vs Most Added to Cart Products -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white border border-neutral-200 rounded-lg shadow-2xs overflow-hidden">
                <div class="p-5 border-b border-neutral-200">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900">
                        6. MOST VIEWED / CLICKED PRODUCTS
                    </h3>
                </div>
                <div class="divide-y divide-neutral-200 text-xs">
                    @forelse($report['top_viewed_products'] as $item)
                        <div class="p-4 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <span class="font-bold text-neutral-900 block truncate">{{ $item->product?->title ?? 'Deleted Product' }}</span>
                                <span class="text-[11px] text-neutral-400">{{ $item->product?->category?->name ?? 'Uncategorized' }}</span>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="font-extrabold text-neutral-900 block">{{ $item->views_count }} views</span>
                                <span class="text-[10px] text-neutral-500">{{ $item->unique_viewers }} unique visitors</span>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-neutral-400">No product views recorded yet.</div>
                    @endforelse
                </div>
            </div>

            <div class="bg-white border border-neutral-200 rounded-lg shadow-2xs overflow-hidden">
                <div class="p-5 border-b border-neutral-200">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900">
                        7. MOST ADDED TO CART PRODUCTS
                    </h3>
                </div>
                <div class="divide-y divide-neutral-200 text-xs">
                    @forelse($report['top_cart_products'] as $item)
                        <div class="p-4 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <span class="font-bold text-neutral-900 block truncate">{{ $item->product?->title ?? 'Deleted Product' }}</span>
                                <span class="text-[11px] text-neutral-400">{{ $item->product?->category?->name ?? 'Uncategorized' }}</span>
                            </div>
                            <span class="px-2.5 py-1 bg-amber-100 text-amber-900 font-bold rounded-md shrink-0">
                                {{ $item->cart_adds }} cart adds
                            </span>
                        </div>
                    @empty
                        <div class="p-6 text-center text-neutral-400">No cart additions recorded yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Note about Google Search Console Impressions / Ranking -->
        <div class="bg-[#faf8f5] border border-neutral-200 p-5 rounded-lg text-xs text-neutral-700 space-y-2">
            <strong class="uppercase tracking-wider text-neutral-900 block">Note on Google Search Impressions &amp; Keyword Ranking Position:</strong>
            <p>
                আপনার ওয়েবসাইটে কতজন ভিজিটর Google থেকে ক্লিক করে এসেছে, কোন প্রোডাক্ট দেখেছে, কার্টে রেখেছে এবং চেকআউট পর্যন্ত গিয়ে কেনেনি — এই সব ডাটা এখানে রিয়েল-টাইমে দেখাবে।
                তবে Google সার্চ রেজাল্টে আপনার সাইট কতবার দেখা গেছে (Impressions) এবং কোন পজিশনে র‍্যাংক করছে (Ranking Position), সেই তথ্য শুধু Google-এর সার্ভারে থাকে — যা <strong>Google Search Console</strong> ও <strong>Google Analytics (GA4)</strong> ড্যাশবোর্ডে দেখতে পাবেন।
            </p>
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

    const dailyCanvas = document.getElementById('analyticsDailyChart');
    if (dailyCanvas) {
        new Chart(dailyCanvas, {
            data: {
                labels: @json($series['labels']),
                datasets: [
                    {
                        type: 'line',
                        label: 'Visitors',
                        data: @json($series['visitors']),
                        borderColor: '#1c1c1c',
                        backgroundColor: 'rgba(28, 28, 28, 0.08)',
                        borderWidth: 2.5,
                        tension: 0.35,
                        fill: true,
                    },
                    {
                        type: 'bar',
                        label: 'Orders Placed',
                        data: @json($series['orders']),
                        backgroundColor: '#10b981',
                        borderRadius: 5,
                    },
                    {
                        type: 'bar',
                        label: 'Abandoned Checkouts',
                        data: @json($series['abandoned']),
                        backgroundColor: '#ef4444',
                        borderRadius: 5,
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
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(0,0,0,0.05)' } }
                }
            }
        });
    }

    const deviceCanvas = document.getElementById('analyticsDeviceChart');
    if (deviceCanvas) {
        const labels = @json(array_column($devices, 'device'));
        const values = @json(array_column($devices, 'count'));
        const colors = ['#1c1c1c', '#c9a66b', '#2563eb'];

        new Chart(deviceCanvas, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: labels.map((_, i) => colors[i % colors.length]),
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } }
                }
            }
        });
    }
});
</script>
@endpush
