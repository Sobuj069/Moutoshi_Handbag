@extends('layouts.app')

@section('title', 'Checkout | Moutoshi Handbag BD')
@section('meta_robots', 'noindex, nofollow')

@section('content')

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-16"
         x-data="checkoutPageManager()">
        
        <div class="mb-10 text-center">
            <h1 class="text-3xl font-extrabold uppercase tracking-[0.15em] text-neutral-900 font-sans">
                CHECKOUT
            </h1>
            <p class="text-xs text-neutral-500 uppercase tracking-wider mt-1">Please enter your shipping address to place the order</p>
        </div>

        @if(empty($cart) || count($cart) === 0)
            <div class="max-w-md mx-auto text-center py-16 bg-white border border-neutral-200 p-8 shadow-xs">
                <div class="w-16 h-16 mx-auto mb-4 text-neutral-300">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                </div>
                <h2 class="text-lg font-bold uppercase tracking-wider text-neutral-900 mb-2">Your Shopping Bag is Empty</h2>
                <p class="text-xs text-neutral-500 mb-6">Please select and add a handbag to your bag before proceeding to checkout.</p>
                <a href="{{ route('shop.index', 'all') }}" class="inline-block bg-[#1c1c1c] text-white text-xs font-bold tracking-[0.2em] uppercase py-3.5 px-8 hover:bg-neutral-800 transition">
                    EXPLORE BAGS (ব্যাগ দেখুন)
                </a>
            </div>
        @else
            <form action="{{ route('checkout.process') }}" method="POST">
                @csrf

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14">
                
                <!-- Left: Shipping & Payment Details (7 cols) -->
                <div class="lg:col-span-7 space-y-8">
                    
                    <!-- 1. Customer Information -->
                    <div class="bg-white border border-neutral-200 p-6 sm:p-8">
                        <h2 class="text-sm font-bold uppercase tracking-[0.15em] text-neutral-900 font-sans pb-4 border-b border-neutral-200 mb-6 flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-[#1c1c1c] text-white flex items-center justify-center text-xs">1</span>
                            CUSTOMER INFORMATION (গ্রাহকের তথ্য)
                        </h2>

                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1.5">
                                    Full Name / আপনার পুরো নাম *
                                </label>
                                <input type="text" name="customer_name" required value="{{ old('customer_name', auth()->check() && !auth()->user()->is_admin ? auth()->user()->name : '') }}"
                                       @input="saveCheckoutDraft()" @blur="saveCheckoutDraft()"
                                       placeholder="e.g. Nusrat Jahan"
                                       class="w-full text-xs px-4 py-3 border border-neutral-300 focus:outline-none focus:border-black transition">
                                @error('customer_name') <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1.5">
                                        Mobile Number / মোবাইল নাম্বার <span x-show="!hasSavedPhone">*</span>
                                        <span x-show="hasSavedPhone" x-cloak class="text-[10px] font-semibold text-emerald-700 normal-case tracking-normal ml-1">(Auto-filled • Editable)</span>
                                    </label>
                                    <input type="tel" name="customer_phone" x-model="customerPhone" :required="!hasSavedPhone"
                                           @input="onPhoneInput()" @blur="onPhoneInput()"
                                           placeholder="01XXXXXXXXX"
                                           class="w-full text-xs px-4 py-3 border border-neutral-300 focus:outline-none focus:border-black transition">
                                    <p x-show="hasSavedPhone" x-cloak class="text-[11px] text-emerald-700 mt-1">
                                        ✓ আপনার নাম্বার অটো-ফিলাপ করা হয়েছে — চাইলে পরিবর্তন করতে পারবেন।
                                    </p>
                                    @error('customer_phone') <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1.5">
                                        Email / ইমেইল (Optional)
                                    </label>
                                    <input type="email" name="customer_email" value="{{ old('customer_email', auth()->check() && !auth()->user()->is_admin ? auth()->user()->email : '') }}"
                                           @input="saveCheckoutDraft()" @blur="saveCheckoutDraft()"
                                           placeholder="you@email.com"
                                           class="w-full text-xs px-4 py-3 border border-neutral-300 focus:outline-none focus:border-black transition">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Delivery Location -->
                    <div class="bg-white border border-neutral-200 p-6 sm:p-8">
                        <h2 class="text-sm font-bold uppercase tracking-[0.15em] text-neutral-900 font-sans pb-4 border-b border-neutral-200 mb-6 flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-[#1c1c1c] text-white flex items-center justify-center text-xs">2</span>
                            DELIVERY ZONE & ADDRESS (ডেলিভারি ঠিকানা)
                        </h2>

                        <!-- 2.1 Division Selector (Auto Calculates Delivery Charge) -->
                        <div class="mb-5">
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1.5 flex items-center justify-between">
                                <span>Select Division / বিভাগ নির্বাচন করুন *</span>
                                <span class="text-[11px] font-semibold text-neutral-500 font-sans" x-text="division === 'dhaka' ? 'Inside Dhaka (৳ ' + insideRate + ')' : 'Outside Dhaka (৳ ' + outsideRate + ')'"></span>
                            </label>
                            <div class="relative">
                                <select name="division" x-model="division" @change="onDivisionChange()" 
                                        class="w-full text-xs px-4 py-3 border border-neutral-300 bg-white font-medium focus:outline-none focus:border-black transition appearance-none cursor-pointer">
                                    <option value="dhaka">Dhaka Division (ঢাকা বিভাগ) — Delivery ৳ 80</option>
                                    <option value="chattogram">Chattogram / Chittagong (চট্টগ্রাম বিভাগ) — Delivery ৳ 130</option>
                                    <option value="rajshahi">Rajshahi (রাজশাহী বিভাগ) — Delivery ৳ 130</option>
                                    <option value="khulna">Khulna (খুলনা বিভাগ) — Delivery ৳ 130</option>
                                    <option value="barishal">Barishal (বরিশাল বিভাগ) — Delivery ৳ 130</option>
                                    <option value="sylhet">Sylhet (সিলেট বিভাগ) — Delivery ৳ 130</option>
                                    <option value="rangpur">Rangpur (রংপুর বিভাগ) — Delivery ৳ 130</option>
                                    <option value="mymensingh">Mymensingh (ময়মনসিংহ বিভাগ) — Delivery ৳ 130</option>
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-neutral-500">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                </div>
                            </div>
                            <p class="text-[11px] text-neutral-500 mt-1.5 flex items-center gap-1.5">
                                <span class="text-green-600 font-bold">✓</span>
                                <span>ঢাকা বিভাগ নির্বাচন করলে ডেলিভারি চার্জ অটোমেটিক <strong>৳ ৮০</strong>, ঢাকার বাইরের যেকোনো বিভাগে <strong>৳ ১৩০</strong> হবে।</span>
                            </p>
                        </div>

                        <!-- 2.2 Zone Toggle / Visual Area Cards -->
                        <div class="mb-5">
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-2">
                                Delivery Area (ডেলিভারি এরিয়া) *
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <label class="flex items-center justify-between p-4 border cursor-pointer transition"
                                       :class="cityZone === 'inside_dhaka' ? 'border-[#1c1c1c] bg-neutral-50 shadow-xs ring-1 ring-black' : 'border-neutral-200 text-neutral-600'">
                                    <div class="flex items-center gap-2.5">
                                        <input type="radio" name="city_zone" value="inside_dhaka" x-model="cityZone" @change="onZoneChange('inside_dhaka')" class="text-black">
                                        <div>
                                            <span class="font-bold block">Inside Dhaka (ঢাকার ভেতর)</span>
                                            <span class="text-[11px] text-neutral-500">Delivery in 24-48 Hours</span>
                                        </div>
                                    </div>
                                    <span class="font-extrabold text-neutral-900 text-sm">৳ <span x-text="insideRate">80</span></span>
                                </label>

                                <label class="flex items-center justify-between p-4 border cursor-pointer transition"
                                       :class="cityZone === 'outside_dhaka' ? 'border-[#1c1c1c] bg-neutral-50 shadow-xs ring-1 ring-black' : 'border-neutral-200 text-neutral-600'">
                                    <div class="flex items-center gap-2.5">
                                        <input type="radio" name="city_zone" value="outside_dhaka" x-model="cityZone" @change="onZoneChange('outside_dhaka')" class="text-black">
                                        <div>
                                            <span class="font-bold block">Outside Dhaka (ঢাকার বাইরে)</span>
                                            <span class="text-[11px] text-neutral-500">Delivery in 48-72 Hours</span>
                                        </div>
                                    </div>
                                    <span class="font-extrabold text-neutral-900 text-sm">৳ <span x-text="outsideRate">130</span></span>
                                </label>
                            </div>
                        </div>

                        <!-- Address -->
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1.5">
                                Full Address / সম্পূর্ণ ডেলিভারি ঠিকানা *
                            </label>
                            <textarea name="delivery_address" required rows="3" 
                                      @input="saveCheckoutDraft()" @blur="saveCheckoutDraft()"
                                      placeholder="House number, Road number, Area / Thana, City / District"
                                      class="w-full text-xs px-4 py-3 border border-neutral-300 focus:outline-none focus:border-black transition">{{ old('delivery_address') }}</textarea>
                            @error('delivery_address') <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="mt-4">
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1.5">
                                Order Notes / বিশেষ নির্দেশনা (Optional)
                            </label>
                            <input type="text" name="notes" value="{{ old('notes') }}"
                                   placeholder="e.g. Please deliver after 4 PM"
                                   class="w-full text-xs px-4 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                        </div>
                    </div>

                    <!-- 3. Payment Method -->
                    <div class="bg-white border border-neutral-200 p-6 sm:p-8">
                        <h2 class="text-sm font-bold uppercase tracking-[0.15em] text-neutral-900 font-sans pb-4 border-b border-neutral-200 mb-6 flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-[#1c1c1c] text-white flex items-center justify-center text-xs">3</span>
                            PAYMENT METHOD (পেমেন্ট পদ্ধতি)
                        </h2>

                        <div class="space-y-3 text-xs">
                            <label class="flex items-center gap-3 p-4 border border-black bg-neutral-50 cursor-pointer">
                                <input type="radio" name="payment_method" value="cash_on_delivery" checked class="text-black">
                                <div>
                                    <span class="font-bold text-neutral-900 block">Cash on Delivery (ক্যাশ অন ডেলিভারি)</span>
                                    <span class="text-[11px] text-neutral-500">পণ্য ডেলিভারি পাওয়ার পর সম্পূর্ণ টাকা পরিশোধ করুন।</span>
                                </div>
                            </label>

                            <label class="flex items-center gap-3 p-4 border border-neutral-200 cursor-pointer hover:bg-neutral-50">
                                <input type="radio" name="payment_method" value="bkash" class="text-black">
                                <div>
                                    <span class="font-bold text-neutral-900 block">bKash / Nagad Send Money</span>
                                    <span class="text-[11px] text-neutral-500">বিকাশ বা নগদ-এ সেন্ড মানি করে অর্ডার কনফার্ম করতে পারেন।</span>
                                </div>
                            </label>
                        </div>
                    </div>

                </div>

                <!-- Right: Order Summary (5 cols) -->
                <div class="lg:col-span-5 space-y-6">
                    <div class="bg-[#faf8f5] border border-neutral-200 p-6 sm:p-8 sticky top-28">
                        <h3 class="text-sm font-bold uppercase tracking-[0.15em] text-neutral-900 font-sans pb-4 border-b border-neutral-200">
                            YOUR ORDER SUMMARY
                        </h3>

                        <!-- Items list -->
                        <div class="py-4 divide-y divide-neutral-200 max-h-72 overflow-y-auto">
                            @foreach($cart as $item)
                                <div class="py-3 flex items-center gap-3">
                                    <div class="relative w-14 h-16 bg-white border border-neutral-200 shrink-0">
                                        <img src="{{ $item['image'] }}" alt="{{ $item['title'] ?? $item['name'] ?? 'Product' }}" class="w-full h-full object-cover">
                                        <span class="absolute -top-1.5 -right-1.5 w-4 h-4 rounded-full bg-neutral-800 text-white text-[10px] font-bold flex items-center justify-center">
                                            {{ $item['quantity'] }}
                                        </span>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h4 class="text-xs font-semibold uppercase text-neutral-900 truncate">{{ $item['title'] ?? $item['name'] ?? 'Product' }}</h4>
                                        @if(!empty($item['variant']))
                                            <p class="text-[11px] text-neutral-600 leading-snug">{{ $item['variant'] }}</p>
                                        @endif
                                        @if(!empty($item['custom_text']))
                                            <span class="inline-block mt-1 px-2 py-0.5 bg-amber-50 border border-amber-300 text-amber-950 text-[10px] font-bold rounded-xs">
                                                ✨ Custom Print: "{{ $item['custom_text'] }}"
                                            </span>
                                        @endif
                                    </div>
                                    <span class="text-xs font-bold text-neutral-900 shrink-0">
                                        ৳ {{ number_format($item['price'] * $item['quantity'], 0) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>

                        <!-- Promo / Coupon Code -->
                        <div class="pt-4 border-t border-neutral-200 space-y-2">
                            <label for="checkout-coupon-input" class="block text-[11px] font-bold uppercase tracking-wider text-neutral-700">
                                🎟️ Promo / Coupon Code (Optional)
                            </label>
                            <div class="flex gap-2">
                                <input id="checkout-coupon-input"
                                       type="text"
                                       x-model="couponInput"
                                       @keydown.enter.prevent="applyCoupon()"
                                       placeholder="e.g. EID10, FREEDELIVERY"
                                       class="flex-1 text-xs px-3 py-2 border border-neutral-300 bg-white font-mono uppercase focus:outline-none focus:border-black">
                                <button type="button"
                                        @click="applyCoupon()"
                                        :disabled="couponBusy"
                                        class="px-4 py-2 bg-[#1c1c1c] hover:bg-black text-white text-[11px] font-bold uppercase tracking-wider transition cursor-pointer disabled:opacity-50">
                                    <span x-text="couponBusy ? '...' : 'Apply'"></span>
                                </button>
                            </div>
                            <input type="hidden" name="coupon_code" :value="appliedCouponCode">
                            <div x-show="appliedCouponCode" x-cloak class="flex items-center justify-between bg-emerald-50 border border-emerald-200 px-3 py-1.5 text-[11px] text-emerald-800">
                                <span>✓ Applied: <strong class="font-mono" x-text="appliedCouponCode"></strong> (-৳<span x-text="discountAmount.toLocaleString()"></span>)</span>
                                <button type="button" @click="removeCoupon()" class="text-red-600 font-bold underline cursor-pointer">Remove</button>
                            </div>
                            <p x-show="couponFeedback" x-cloak
                               :class="couponError ? 'text-red-600' : 'text-emerald-700'"
                               class="text-[11px] font-semibold" x-text="couponFeedback"></p>
                        </div>

                        <!-- Calculations -->
                        <div class="pt-4 border-t border-neutral-200 space-y-2 text-xs">
                            <div class="flex justify-between text-neutral-600">
                                <span>Subtotal:</span>
                                <span class="font-bold text-neutral-900">৳ {{ number_format($subtotal, 0) }}</span>
                            </div>
                            <div class="flex justify-between text-neutral-600">
                                <span>Delivery Charge:</span>
                                <span class="font-bold text-neutral-900" x-text="'৳ ' + deliveryCharge">৳ {{ ($insideDhaka == 60 || !$insideDhaka) ? 80 : $insideDhaka }}</span>
                            </div>
                            <div x-show="discountAmount > 0" x-cloak class="flex justify-between text-emerald-700 font-bold">
                                <span>Coupon Discount (<span x-text="appliedCouponCode"></span>):</span>
                                <span>-৳ <span x-text="discountAmount.toLocaleString()"></span></span>
                            </div>
                            <div class="flex justify-between text-base font-extrabold text-neutral-950 pt-3 border-t border-neutral-200">
                                <span>Total Payable:</span>
                                <span>৳ <span x-text="grandTotal.toLocaleString()"></span></span>
                            </div>
                        </div>

                        <!-- Submit Order Button -->
                        <div class="pt-6">
                            <button type="submit" 
                                    class="w-full bg-[#1c1c1c] text-white py-4 px-6 text-xs font-bold tracking-[0.2em] uppercase hover:bg-neutral-800 transition shadow-md">
                                PLACE ORDER (অর্ডার সম্পূর্ণ করুন)
                            </button>
                            <p class="text-[10px] text-center text-neutral-500 mt-3">
                                🔒 Secure SSL checkout with instant order confirmation
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </form>
        @endif

    </div>

    <script>
        function checkoutPageManager() {
            return {
                cityZone: 'inside_dhaka',
                division: 'dhaka',
                subtotal: {{ (float) $subtotal }},
                insideRate: {{ ($insideDhaka == 60 || !$insideDhaka) ? 80 : (float) $insideDhaka }},
                outsideRate: {{ ($outsideDhaka == 120 || !$outsideDhaka) ? 130 : (float) $outsideDhaka }},
                customerPhone: @json((string) old('customer_phone', $savedPhone ?? (auth()->check() && !auth()->user()->is_admin ? (string) auth()->user()->phone : ''))),
                hasSavedPhone: @json(!empty($savedPhone)),
                couponInput: @json((string) ($appliedCouponCode ?? '')),
                appliedCouponCode: @json((string) ($appliedCouponCode ?? '')),
                discountAmount: {{ (float) ($appliedCouponDiscount ?? 0) }},
                couponBusy: false,
                couponFeedback: '',
                couponError: false,
                draftTimer: null,
                init() {
                    if (!this.customerPhone) {
                        try {
                            const lsPhone = (localStorage.getItem('moutoshi_customer_phone') || '').trim();
                            if (lsPhone) {
                                this.customerPhone = lsPhone;
                                this.hasSavedPhone = true;
                                this.saveCheckoutDraft();
                            }
                        } catch (e) {}
                    }
                    const initEventId = @json($metaInitiateEventId ?? null);
                    if (typeof window.fbq === 'function' && this.subtotal > 0 && initEventId) {
                        window.fbq('track', 'InitiateCheckout', {
                            value: this.subtotal,
                            currency: 'BDT',
                            content_type: 'product'
                        }, { eventID: initEventId });
                    }
                },
                async applyCoupon() {
                    const code = (this.couponInput || '').trim();
                    if (!code) {
                        this.couponError = true;
                        this.couponFeedback = 'Please enter a coupon code.';
                        return;
                    }
                    this.couponBusy = true;
                    this.couponFeedback = '';
                    this.couponError = false;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        const res = await fetch(@json(route('checkout.apply-coupon')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': token,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                coupon_code: code,
                                city_zone: this.cityZone,
                            }),
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.appliedCouponCode = data.code || code.toUpperCase();
                            this.couponInput = this.appliedCouponCode;
                            this.discountAmount = Number(data.discount || 0);
                            this.couponError = false;
                            this.couponFeedback = data.message || 'Coupon applied!';
                        } else {
                            this.appliedCouponCode = '';
                            this.discountAmount = 0;
                            this.couponError = true;
                            this.couponFeedback = data.message || 'Invalid coupon code.';
                        }
                    } catch (e) {
                        this.couponError = true;
                        this.couponFeedback = 'Could not verify coupon right now.';
                    } finally {
                        this.couponBusy = false;
                    }
                },
                async removeCoupon() {
                    this.couponBusy = true;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        await fetch(@json(route('checkout.apply-coupon')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': token,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ remove: true }),
                        });
                    } catch (e) {}
                    this.appliedCouponCode = '';
                    this.couponInput = '';
                    this.discountAmount = 0;
                    this.couponFeedback = '';
                    this.couponError = false;
                    this.couponBusy = false;
                },
                onPhoneInput() {
                    const trimmed = (this.customerPhone || '').trim();
                    if (trimmed && window.Alpine && Alpine.store('cart')) {
                        Alpine.store('cart').setSavedPhone(trimmed);
                    }
                    this.saveCheckoutDraft();
                },
                onDivisionChange() {
                    if (this.division === 'dhaka') {
                        this.cityZone = 'inside_dhaka';
                    } else {
                        this.cityZone = 'outside_dhaka';
                    }
                    if (this.appliedCouponCode) {
                        this.applyCoupon();
                    }
                },
                onZoneChange(zone) {
                    this.cityZone = zone;
                    if (zone === 'inside_dhaka') {
                        this.division = 'dhaka';
                    } else if (this.division === 'dhaka') {
                        this.division = 'chattogram';
                    }
                    if (this.appliedCouponCode) {
                        this.applyCoupon();
                    }
                },
                get deliveryCharge() {
                    return (this.cityZone === 'inside_dhaka') ? this.insideRate : this.outsideRate;
                },
                get grandTotal() {
                    return Math.max(0, (this.subtotal + this.deliveryCharge) - (Number(this.discountAmount) || 0));
                },
                saveCheckoutDraft() {
                    clearTimeout(this.draftTimer);
                    this.draftTimer = setTimeout(() => {
                        const name = document.querySelector('input[name="customer_name"]')?.value?.trim() || '';
                        const phone = document.querySelector('input[name="customer_phone"]')?.value?.trim() || '';
                        const email = document.querySelector('input[name="customer_email"]')?.value?.trim() || '';
                        const address = document.querySelector('textarea[name="delivery_address"]')?.value?.trim() || '';
                        if (!phone && !name && !email) return;
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        fetch(@json(route('analytics.checkout-draft')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': token,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                customer_name: name,
                                customer_phone: phone,
                                customer_email: email,
                                delivery_address: address,
                            }),
                        }).catch(() => {});
                    }, 700);
                }
            };
        }
    </script>

@endsection
