<footer class="bg-[#1c1c1c] text-white pt-16 pb-12 border-t border-neutral-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Top Footer Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10 pb-12 border-b border-neutral-800">
            
            <!-- Brand Column (2 cols on desktop) -->
            <div class="lg:col-span-2 space-y-4">
                <a href="{{ route('home') }}" class="inline-block mb-2" aria-label="Moutoshi Handbag Home">
                    <img src="{{ \App\Support\ImageOptimizer::webpUrl(asset('assets/images/logo-white-transparent.png')) }}" 
                         alt="Moutoshi Handbag" 
                         width="79"
                         height="48"
                         loading="lazy"
                         decoding="async"
                         class="h-12 w-auto object-contain">
                </a>
                <p class="text-xs text-neutral-300 leading-relaxed font-light max-w-sm">
                    {{ \App\Models\Setting::get('about_footer', 'Moutoshi Handbag — Handbag Haven. Discover your style with the perfect canvas & fashion handbag for every occasion. Built for university, college, and everyday elegance in Bangladesh.') }}
                </p>
                <div class="text-xs text-neutral-300 space-y-1.5 pt-1">
                    <p>📍 {{ \App\Models\Setting::get('address', 'Dhaka, Bangladesh') }}</p>
                    <p>📞 {{ \App\Models\Setting::get('phone', '+880 1711-223344') }} (Daily 10 AM - 10 PM)</p>
                    <p>✉️ {{ \App\Models\Setting::get('email', 'support@moutoshihandbag.shop') }}</p>
                </div>
            </div>

            <!-- Customer Care -->
            <div>
                <h2 class="text-xs font-bold tracking-[0.2em] uppercase text-white mb-4 font-sans">
                    CUSTOMER CARE
                </h2>
                <ul class="space-y-2.5 text-xs text-neutral-300 font-light tracking-wide uppercase">
                    <li><a href="{{ route('order.track') }}" class="hover:text-white transition">Track Your Order</a></li>
                    <li><a href="{{ route('page.exchange-policy') }}" class="hover:text-white transition">Exchange &amp; Return</a></li>
                    <li><a href="{{ route('page.faqs') }}" class="hover:text-white transition">Help &amp; FAQs</a></li>
                    <li><a href="{{ route('page.complaint') }}" class="text-red-300 hover:text-white transition">Complaint Portal</a></li>
                    <li><a href="{{ route('page.contact') }}" class="hover:text-white transition">Contact Us</a></li>
                    <li><a href="{{ route('page.privacy-policy') }}" class="hover:text-white transition">Privacy Policy</a></li>
                    <li><a href="{{ route('page.terms') }}" class="hover:text-white transition">Terms of Service</a></li>
                </ul>
            </div>

            <!-- Company & Journal -->
            <div>
                <h2 class="text-xs font-bold tracking-[0.2em] uppercase text-white mb-4 font-sans">
                    ABOUT MOUTOSHI
                </h2>
                <ul class="space-y-2.5 text-xs text-neutral-300 font-light tracking-wide uppercase">
                    <li><a href="{{ route('shop.index', 'tote-bags') }}" class="hover:text-white transition">Canvas Tote Bags</a></li>
                    <li><a href="{{ route('shop.index', 'shoulder-bags') }}" class="hover:text-white transition">Shoulder Bags</a></li>
                    <li><a href="{{ route('shop.index', 'crossbody-bags') }}" class="hover:text-white transition">Crossbody Bags</a></li>
                    <li><a href="{{ route('page.about') }}" class="hover:text-white transition">Our Story (About Us)</a></li>
                    <li><a href="{{ route('page.founder') }}" class="hover:text-white transition">Meet Founder &amp; CEO</a></li>
                    <li><a href="{{ route('blog.index') }}" class="hover:text-white transition">Bag Talks Journal</a></li>
                    <li><a href="{{ route('page.b2b') }}" class="text-[#e5c78e] hover:text-white transition">Corporate &amp; B2B</a></li>
                    <li><a href="{{ route('customer.login') }}" class="hover:text-white transition">My Account</a></li>
                </ul>
            </div>

            <!-- Newsletter Subscription -->
            <div class="space-y-4">
                <h2 class="text-xs font-bold tracking-[0.2em] uppercase text-white font-sans">
                    NEWSLETTER
                </h2>
                <p class="text-xs text-neutral-300 font-light leading-relaxed">
                    Subscribe to receive secret discount drops, restock alerts, and VIP fashion updates.
                </p>
                <form @submit.prevent="alert('Thank you for subscribing to Moutoshi Handbag!')" class="space-y-2">
                    <div class="relative">
                        <input type="email" required placeholder="Enter your email" aria-label="Email address for newsletter"
                               class="w-full bg-neutral-900 border border-neutral-600 px-4 py-2.5 text-xs text-white placeholder-neutral-400 focus:outline-none focus:border-[#e5c78e]">
                        <button type="submit" class="absolute right-1 top-1 bottom-1 px-3 bg-[#c9a66b] text-[#1c1c1c] text-[10px] font-extrabold uppercase tracking-wider hover:bg-[#e5c78e] transition cursor-pointer">
                            JOIN
                        </button>
                    </div>
                </form>

                <!-- Social Icons -->
                <div class="pt-2 flex items-center space-x-4 text-neutral-300">
                    <a href="{{ \App\Models\Setting::get('facebook_url', '#') }}" target="_blank" rel="noopener noreferrer" class="hover:text-white transition p-1" aria-label="Facebook">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                    </a>
                    <a href="{{ \App\Models\Setting::get('instagram_url', '#') }}" target="_blank" rel="noopener noreferrer" class="hover:text-white transition p-1" aria-label="Instagram">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                    </a>
                </div>
            </div>

        </div>

        <!-- Bottom Footer (Copyright & Payment Badges) -->
        <div class="pt-8 flex flex-col md:flex-row items-center justify-between text-xs text-neutral-300 font-light gap-4">
            <p>© {{ date('Y') }} Moutoshi Handbag Bangladesh. All rights reserved. Handbag Haven.</p>
            <div class="flex items-center gap-3 text-neutral-200 text-[11px] font-medium uppercase tracking-wider">
                <span class="px-2 py-1 bg-neutral-900 rounded-sm">Cash on Delivery</span>
                <span class="px-2 py-1 bg-neutral-900 rounded-sm">bKash</span>
                <span class="px-2 py-1 bg-neutral-900 rounded-sm">Nagad</span>
                <span class="px-2 py-1 bg-neutral-900 rounded-sm">Visa / Master</span>
            </div>
        </div>

    </div>
</footer>
