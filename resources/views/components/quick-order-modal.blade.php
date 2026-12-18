<div x-data
     x-show="$store.cart.buyNowModalOpen" 
     class="fixed inset-0 z-50 overflow-y-auto" 
     x-cloak>
    <!-- Backdrop -->
    <div x-show="$store.cart.buyNowModalOpen" 
         x-transition:enter="ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="$store.cart.closeBuyNow()" 
         class="fixed inset-0 bg-black/60 backdrop-blur-xs"></div>

    <div class="relative min-h-screen flex items-center justify-center p-4">
        <div x-show="$store.cart.buyNowModalOpen" 
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             x-data="quickOrderModalManager()"
             class="relative bg-white w-full max-w-lg shadow-2xl p-6 md:p-8 border border-neutral-200 max-h-[90vh] overflow-y-auto">
            
            <div class="flex items-center justify-between pb-4 border-b border-neutral-200">
                <div>
                    <h3 class="text-sm font-bold tracking-[0.15em] uppercase text-neutral-900 font-sans">
                        QUICK CASH ON DELIVERY
                    </h3>
                    <p class="text-[11px] text-neutral-500">অর্ডার করতে নিচের তথ্যগুলো পূরণ করুন</p>
                </div>
                <button type="button" @click="$store.cart.closeBuyNow()" aria-label="Close quick order modal" class="text-neutral-500 hover:text-black p-1 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Product Summary -->
            <template x-if="$store.cart.buyNowProduct">
                <div class="flex items-center gap-4 py-4 border-b border-neutral-100 bg-[#faf8f5] p-3 my-4">
                    <img :src="$store.cart.buyNowProduct.primary_image || $store.cart.buyNowProduct.image" 
                         :alt="$store.cart.buyNowProduct.title" 
                         class="w-16 h-16 object-cover border border-neutral-200">
                    <div class="flex-1 min-w-0">
                        <h4 class="text-xs font-bold text-neutral-900 uppercase" x-text="$store.cart.buyNowProduct.title"></h4>
                        <p class="text-[11px] text-neutral-600 mt-0.5 leading-snug" x-show="$store.cart.buyNowProduct.selectedVariant" x-text="$store.cart.buyNowProduct.selectedVariant"></p>
                        <template x-if="$store.cart.buyNowProduct.customization && $store.cart.buyNowProduct.customization.custom_text">
                            <span class="inline-block mt-1 px-2 py-0.5 bg-amber-100 border border-amber-300 text-amber-950 text-[10px] font-bold rounded-xs"
                                  x-text="'✨ Print: &quot;' + $store.cart.buyNowProduct.customization.custom_text + '&quot;'"></span>
                        </template>
                        <div class="text-xs font-extrabold text-neutral-900 mt-1">
                            ৳ <span x-text="Number($store.cart.buyNowProduct.price || 0).toLocaleString()"></span>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Quick Checkout Form -->
            <form action="{{ route('checkout.quick') }}" method="POST" class="space-y-4">
                @csrf
                <template x-if="$store.cart.buyNowProduct">
                    <div>
                        <input type="hidden" name="product_id" :value="$store.cart.buyNowProduct.id">
                        <input type="hidden" name="variant" :value="$store.cart.buyNowProduct.selectedVariant || ''">
                        <input type="hidden" name="custom_text" :value="$store.cart.buyNowProduct.customization?.custom_text || ''">
                        <input type="hidden" name="custom_size" :value="$store.cart.buyNowProduct.customization?.custom_size || ''">
                        <input type="hidden" name="custom_color" :value="$store.cart.buyNowProduct.customization?.custom_color || ''">
                        <input type="hidden" name="custom_placement" :value="$store.cart.buyNowProduct.customization?.custom_placement || ''">
                        <input type="hidden" name="custom_font" :value="$store.cart.buyNowProduct.customization?.custom_font || ''">
                        <input type="hidden" name="custom_text_color" :value="$store.cart.buyNowProduct.customization?.custom_text_color || ''">
                    </div>
                </template>

                <!-- Quantity -->
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 uppercase tracking-wider mb-1">Quantity / পরিমাণ</label>
                    <div class="flex items-center w-28 border border-neutral-300">
                        <button type="button" @click="if (qty > 1) qty--" class="px-3 py-1 text-sm bg-neutral-100 hover:bg-neutral-200">-</button>
                        <input type="number" name="quantity" x-model="qty" readonly class="w-full text-center text-xs font-bold py-1 border-none focus:outline-none">
                        <button type="button" @click="qty++" class="px-3 py-1 text-sm bg-neutral-100 hover:bg-neutral-200">+</button>
                    </div>
                </div>

                <!-- Customer Name -->
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 uppercase tracking-wider mb-1">Your Full Name / আপনার নাম *</label>
                    <input type="text" name="customer_name" x-model="quickName" @input="saveQuickDraft()" @blur="saveQuickDraft()" required placeholder="e.g. Tanzina Akter" 
                           class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                </div>

                 <!-- Phone Number -->
                 <div>
                     <label class="block text-xs font-semibold text-neutral-700 uppercase tracking-wider mb-1">
                         Mobile Number (WhatsApp) / মোবাইল নাম্বার <span x-show="!hasSavedQuickPhone">*</span>
                         <span x-show="hasSavedQuickPhone" x-cloak class="text-[10px] font-semibold text-emerald-700 normal-case tracking-normal ml-1">(Auto-filled • Editable)</span>
                     </label>
                     <input type="tel" name="customer_phone" x-model="quickPhone" @input="saveQuickDraft()" @blur="saveQuickDraft()" :required="!hasSavedQuickPhone" placeholder="01XXXXXXXXX" 
                            class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                 </div>

                 <!-- Email (Optional for Email Receipt) -->
                 <div>
                     <label class="block text-xs font-semibold text-neutral-700 uppercase tracking-wider mb-1">Email / ইমেইল (Optional — Order Receipt)</label>
                     <input type="email" name="customer_email" value="{{ auth()->check() && !auth()->user()->is_admin ? auth()->user()->email : '' }}" placeholder="yourname@gmail.com"
                            class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                 </div>

                <!-- Division Selector -->
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 uppercase tracking-wider mb-1">Division / বিভাগ নির্বাচন করুন *</label>
                    <select name="division" x-model="division" @change="onDivisionChange()" 
                            class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white font-medium focus:outline-none focus:border-black cursor-pointer">
                        <option value="dhaka">Dhaka Division (ঢাকা বিভাগ) — ৳ 80</option>
                        <option value="chattogram">Chattogram (চট্টগ্রাম বিভাগ) — ৳ 130</option>
                        <option value="rajshahi">Rajshahi (রাজশাহী বিভাগ) — ৳ 130</option>
                        <option value="khulna">Khulna (খুলনা বিভাগ) — ৳ 130</option>
                        <option value="barishal">Barishal (বরিশাল বিভাগ) — ৳ 130</option>
                        <option value="sylhet">Sylhet (সিলেট বিভাগ) — ৳ 130</option>
                        <option value="rangpur">Rangpur (রংপুর বিভাগ) — ৳ 130</option>
                        <option value="mymensingh">Mymensingh (ময়মনসিংহ বিভাগ) — ৳ 130</option>
                    </select>
                </div>

                <!-- Delivery Zone -->
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 uppercase tracking-wider mb-2">Delivery Area / ডেলিভারি এরিয়া *</label>
                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <label class="flex items-center gap-2 p-3 border cursor-pointer transition"
                               :class="cityZone === 'inside_dhaka' ? 'border-black bg-neutral-50 font-bold' : 'border-neutral-200 text-neutral-600'">
                            <input type="radio" name="city_zone" value="inside_dhaka" x-model="cityZone" @change="division = 'dhaka'" class="text-black">
                            <span>Inside Dhaka (৳ <span x-text="insideDhakaRate">80</span>)</span>
                        </label>
                        <label class="flex items-center gap-2 p-3 border cursor-pointer transition"
                               :class="cityZone === 'outside_dhaka' ? 'border-black bg-neutral-50 font-bold' : 'border-neutral-200 text-neutral-600'">
                            <input type="radio" name="city_zone" value="outside_dhaka" x-model="cityZone" @change="if(division === 'dhaka') division = 'chattogram'" class="text-black">
                            <span>Outside Dhaka (৳ <span x-text="outsideDhakaRate">130</span>)</span>
                        </label>
                    </div>
                </div>

                <!-- Full Address -->
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 uppercase tracking-wider mb-1">Full Delivery Address / সম্পূর্ণ ঠিকানা *</label>
                    <textarea name="delivery_address" x-model="quickAddress" @input="saveQuickDraft()" @blur="saveQuickDraft()" required rows="2" placeholder="House, Road, Area, District" 
                              class="w-full text-xs px-3.5 py-2 border border-neutral-300 focus:outline-none focus:border-black"></textarea>
                </div>

                <!-- Price Breakdown -->
                <div class="bg-neutral-50 p-3 text-xs space-y-1.5 border border-neutral-200">
                    <div class="flex justify-between text-neutral-600">
                        <span>Delivery Charge:</span>
                        <span>৳ <span x-text="deliveryCharge"></span></span>
                    </div>
                    <div class="flex justify-between font-extrabold text-neutral-900 text-sm pt-1 border-t border-neutral-200">
                        <span>Total Payable:</span>
                        <span>৳ <span x-text="grandTotal.toLocaleString()"></span></span>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" 
                        class="w-full bg-[#1c1c1c] text-white py-3.5 px-6 text-xs font-bold tracking-[0.2em] uppercase hover:bg-neutral-800 transition">
                    CONFIRM ORDER (অর্ডার নিশ্চিত করুন)
                </button>
                <p class="text-[10px] text-center text-neutral-500">💵 পণ্য হাতে পেয়ে টাকা পরিশোধ করুন (Cash on Delivery)</p>
            </form>

        </div>
    </div>
</div>

@php
    $qoInsideRaw = (float) \App\Models\Setting::get('delivery_inside_dhaka', 80);
    $qoOutsideRaw = (float) \App\Models\Setting::get('delivery_outside_dhaka', 130);
    $qoInsideRate = ($qoInsideRaw == 60 || !$qoInsideRaw) ? 80 : $qoInsideRaw;
    $qoOutsideRate = ($qoOutsideRaw == 120 || !$qoOutsideRaw) ? 130 : $qoOutsideRaw;
    $qoCustomerName = auth()->check() && !auth()->user()->is_admin ? (string) auth()->user()->name : '';
    $qoCustomerPhone = (string) session('customer_phone', auth()->check() && !auth()->user()->is_admin ? (string) auth()->user()->phone : '');
    $qoHasSavedPhone = !empty($qoCustomerPhone);
@endphp
<script>
    function quickOrderModalManager() {
        return {
            cityZone: 'inside_dhaka',
            division: 'dhaka',
            insideDhakaRate: {{ $qoInsideRate }},
            outsideDhakaRate: {{ $qoOutsideRate }},
            qty: 1,
            quickDraftTimer: null,
            quickName: @json($qoCustomerName),
            quickPhone: @json($qoCustomerPhone),
            hasSavedQuickPhone: @json($qoHasSavedPhone),
            quickAddress: '',
            init() {
                if (!this.quickPhone) {
                    try {
                        const lsPhone = (localStorage.getItem('moutoshi_customer_phone') || '').trim();
                        if (lsPhone) {
                            this.quickPhone = lsPhone;
                            this.hasSavedQuickPhone = true;
                        }
                    } catch (e) {}
                }
                window.addEventListener('moutoshi:phone-saved', (e) => {
                    if (e.detail?.phone && !this.quickPhone) {
                        this.quickPhone = e.detail.phone;
                        this.hasSavedQuickPhone = true;
                    }
                });
                window.addEventListener('moutoshi:buynow-opened', (e) => {
                    this.qty = Math.max(1, Number(e.detail?.qty || 1));
                });
            },
            onDivisionChange() {
                if (this.division === 'dhaka') {
                    this.cityZone = 'inside_dhaka';
                } else {
                    this.cityZone = 'outside_dhaka';
                }
            },
            get deliveryCharge() {
                return this.cityZone === 'inside_dhaka' ? this.insideDhakaRate : this.outsideDhakaRate;
            },
            get grandTotal() {
                const product = Alpine.store('cart')?.buyNowProduct;
                const price = product ? Number(product.price || 0) : 0;
                return (price * this.qty) + this.deliveryCharge;
            },
            saveQuickDraft() {
                clearTimeout(this.quickDraftTimer);
                this.quickDraftTimer = setTimeout(() => {
                    if (!this.quickPhone.trim() && !this.quickName.trim()) return;
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const product = Alpine.store('cart')?.buyNowProduct;
                    fetch(@json(route('analytics.checkout-draft')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            customer_name: this.quickName.trim(),
                            customer_phone: this.quickPhone.trim(),
                            delivery_address: this.quickAddress.trim(),
                            product_id: product?.id || null,
                            quantity: this.qty,
                            variant: product?.selectedVariant || '',
                        }),
                    }).catch(() => {});
                }, 700);
            }
        };
    }
</script>
