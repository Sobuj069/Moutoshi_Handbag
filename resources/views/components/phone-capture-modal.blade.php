<div x-data
     x-show="$store.cart.phoneModalOpen"
     class="fixed inset-0 z-[60] overflow-y-auto"
     x-cloak
     @keydown.escape.window="$store.cart.closePhoneModal()">
    <!-- Backdrop -->
    <div x-show="$store.cart.phoneModalOpen"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="$store.cart.closePhoneModal()"
         class="fixed inset-0 bg-black/60 backdrop-blur-xs"></div>

    <div class="relative min-h-screen flex items-center justify-center p-4">
        <div x-show="$store.cart.phoneModalOpen"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="relative bg-white w-full max-w-md shadow-2xl border border-neutral-200 overflow-hidden">

            <!-- Header -->
            <div class="bg-[#1c1c1c] text-white px-6 py-4 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold tracking-[0.25em] uppercase text-[#c9a66b] block">MOUTOSHI HANDBAG</span>
                    <h3 class="text-sm font-bold tracking-[0.12em] uppercase mt-0.5">
                        Enter Your Mobile Number
                    </h3>
                </div>
                <button type="button" @click="$store.cart.closePhoneModal()"
                        class="text-neutral-300 hover:text-white p-1 cursor-pointer" aria-label="Close">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Body -->
            <form @submit.prevent="$store.cart.submitPhoneAndContinue()" class="p-6 space-y-4">
                <p class="text-xs text-neutral-600 leading-relaxed">
                    প্রথমবার ব্যাগে প্রোডাক্ট যোগ করতে আপনার মোবাইল নাম্বার দিন। এটি মাত্র <strong>একবারই</strong> দিতে হবে — পরবর্তীতে আর দিতে হবে না এবং Checkout পেজে অটোমেটিক বসে যাবে।
                </p>

                <div>
                    <label for="cart-capture-phone" class="block text-[11px] font-bold uppercase tracking-wider text-neutral-800 mb-1.5">
                        Mobile Number / মোবাইল নাম্বার *
                    </label>
                    <input id="cart-capture-phone"
                           type="tel"
                           inputmode="tel"
                           autocomplete="tel"
                           x-model="$store.cart.phoneInput"
                           x-effect="if ($store.cart.phoneModalOpen) { $nextTick(() => $el.focus()) }"
                           placeholder="01XXXXXXXXX"
                           required
                           class="w-full text-sm px-4 py-3 border border-neutral-300 focus:outline-none focus:border-black font-mono tracking-wider transition">
                    <p x-show="$store.cart.phoneError"
                       x-text="$store.cart.phoneError"
                       class="text-red-600 text-[11px] font-semibold mt-1.5"></p>
                </div>

                <button type="submit"
                        :disabled="$store.cart.phoneSubmitting"
                        class="w-full bg-[#1c1c1c] hover:bg-black disabled:opacity-60 text-white py-3.5 px-6 text-xs font-bold tracking-[0.18em] uppercase transition cursor-pointer">
                    <span x-text="$store.cart.phoneSubmitting ? 'SAVING & ADDING TO BAG...' : 'CONTINUE & ADD TO BAG (ব্যাগে যোগ করুন)'"></span>
                </button>

                <p class="text-[10px] text-neutral-400 text-center">
                    ✓ এক ক্লিকে Checkout-এ নাম্বার অটো-ফিলাপ হবে — চাইলে অর্ডারের সময় পরিবর্তনও করতে পারবেন।
                </p>
            </form>
        </div>
    </div>
</div>
