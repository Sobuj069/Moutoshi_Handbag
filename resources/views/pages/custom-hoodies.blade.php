@extends('layouts.app')

@section('content')

    <!-- Hero Banner Header -->
    <section class="bg-[#161616] text-white py-12 sm:py-16 border-b border-neutral-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div class="space-y-2.5 max-w-2xl">
                    <span class="inline-flex items-center gap-2 text-[11px] font-bold tracking-[0.25em] uppercase text-[#e5c78e]">
                        <span>✦ MOUTOSHI CUSTOM STUDIO</span>
                        <span class="text-neutral-500">•</span>
                        <span>350 GSM PREMIUM FLEECE</span>
                    </span>
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold uppercase tracking-[0.1em] font-sans leading-tight">
                        DESIGN YOUR OWN HOODIE
                    </h1>
                    <p class="text-xs sm:text-sm text-neutral-300 font-light leading-relaxed">
                        নিজের নাম, প্রিয় শব্দ, বা কাপল নাম লিখে কাস্টমাইজ করুন আপনার পছন্দের হুডি। সাথে সাথে লাইভ প্রিভিউ দেখুন এবং সারা বাংলাদেশে ক্যাশ অন ডেলিভারিতে অর্ডার করুন।
                    </p>
                </div>

                <div class="flex flex-wrap gap-3 text-[11px] font-bold uppercase tracking-wider">
                    <span class="px-3 py-2 bg-neutral-900 border border-neutral-700 text-[#e5c78e]">✓ Free Custom Print</span>
                    <span class="px-3 py-2 bg-neutral-900 border border-neutral-700 text-neutral-200">✓ English &amp; বাংলা</span>
                    <span class="px-3 py-2 bg-neutral-900 border border-neutral-700 text-neutral-200">✓ Cash on Delivery</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Interactive Custom Hoodie Studio -->
    <section id="customizer" class="py-10 sm:py-14 bg-[#faf9f7] border-b border-neutral-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if($hoodieProducts->count() > 0)
                <x-hoodie-customizer :products="$hoodieProducts" instance-id="page_studio" />
            @else
                <div class="p-12 bg-white border border-neutral-200 text-center space-y-3">
                    <h2 class="text-lg font-bold uppercase tracking-wider text-neutral-900">Custom Hoodies Coming Soon</h2>
                    <p class="text-xs text-neutral-600">Our new custom fleece hoodie drop is being restocked. Check back shortly!</p>
                </div>
            @endif
        </div>
    </section>

    <!-- All Custom Hoodie Styles Grid -->
    @if($hoodieProducts->count() > 0)
        <section class="py-14 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-8 gap-4">
                <div>
                    <span class="text-[11px] font-bold tracking-[0.25em] uppercase text-[#85622a] block mb-1">READY TO PERSONALIZE</span>
                    <h2 class="text-2xl font-extrabold uppercase tracking-[0.14em] text-neutral-900 font-sans">
                        CUSTOM HOODIE COLLECTION
                    </h2>
                </div>
                <a href="{{ route('shop.index', 'hoodies') }}"
                   class="text-xs font-bold uppercase tracking-[0.16em] text-neutral-900 hover:text-[#85622a] border-b-2 border-neutral-900 hover:border-[#85622a] pb-0.5 self-start sm:self-auto">
                    View Category Archive →
                </a>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
                @foreach($hoodieProducts as $hoodie)
                    <x-product-card :product="$hoodie" />
                @endforeach
            </div>
        </section>
    @endif

    <!-- Size Chart & Print Quality Guide -->
    <section class="py-14 bg-[#faf8f5] border-t border-neutral-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Size Chart -->
            <div class="bg-white border border-neutral-200 p-6">
                <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#85622a] block mb-1">PERFECT FIT GUIDE</span>
                <h2 class="text-lg font-extrabold uppercase tracking-wider text-neutral-900 mb-4 font-sans">
                    HOODIE SIZE CHART (INCHES)
                </h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead>
                            <tr class="bg-[#1c1c1c] text-white uppercase tracking-wider text-[11px]">
                                <th class="py-2.5 px-3">Size</th>
                                <th class="py-2.5 px-3">Chest (Round)</th>
                                <th class="py-2.5 px-3">Length</th>
                                <th class="py-2.5 px-3">Recommended Fit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            <tr><td class="py-2.5 px-3 font-bold">S</td><td class="py-2.5 px-3">38"</td><td class="py-2.5 px-3">26"</td><td class="py-2.5 px-3 text-neutral-600">Slim / Petite</td></tr>
                            <tr class="bg-neutral-50"><td class="py-2.5 px-3 font-bold">M</td><td class="py-2.5 px-3">40"</td><td class="py-2.5 px-3">27"</td><td class="py-2.5 px-3 text-neutral-600">Regular Medium</td></tr>
                            <tr><td class="py-2.5 px-3 font-bold">L</td><td class="py-2.5 px-3">42"</td><td class="py-2.5 px-3">28"</td><td class="py-2.5 px-3 text-neutral-600">Standard / Relaxed</td></tr>
                            <tr class="bg-neutral-50"><td class="py-2.5 px-3 font-bold">XL</td><td class="py-2.5 px-3">44"</td><td class="py-2.5 px-3">29"</td><td class="py-2.5 px-3 text-neutral-600">Loose / Oversized</td></tr>
                            <tr><td class="py-2.5 px-3 font-bold">XXL</td><td class="py-2.5 px-3">46"</td><td class="py-2.5 px-3">30"</td><td class="py-2.5 px-3 text-neutral-600">Extra Oversized</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Print & Wash Care -->
            <div class="bg-white border border-neutral-200 p-6 flex flex-col justify-between space-y-4">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#85622a] block mb-1">HOW CUSTOMIZATION WORKS</span>
                    <h2 class="text-lg font-extrabold uppercase tracking-wider text-neutral-900 mb-4 font-sans">
                        PRINT QUALITY &amp; WASH CARE
                    </h2>
                    <ul class="space-y-3 text-xs text-neutral-700 leading-relaxed">
                        <li class="flex items-start gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-[#1c1c1c] text-[#e5c78e] text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">1</span>
                            <span><strong>High-Definition Durable Print:</strong> We use premium crack-resistant DTF &amp; matte heat-transfer vinyl that stays crisp wash after wash.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-[#1c1c1c] text-[#e5c78e] text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">2</span>
                            <span><strong>Fast Production &amp; Dispatch:</strong> Your custom hoodie is printed to order in Dhaka within 24 hours and dispatched via Pathao/Steadfast Courier.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-[#1c1c1c] text-[#e5c78e] text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">3</span>
                            <span><strong>Wash Care Tip:</strong> Wash inside-out in cold water. Do not iron directly on the custom print text.</span>
                        </li>
                    </ul>
                </div>

                <div class="p-3.5 bg-[#faf8f4] border border-[#e6dccb] text-xs text-neutral-800">
                    <strong>Couple or Group Order?</strong> Add 2+ custom hoodies with different names to your bag — each hoodie keeps its own unique custom name &amp; size!
                </div>
            </div>
        </div>
    </section>

@endsection
