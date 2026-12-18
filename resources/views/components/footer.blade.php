@php
    $footerPhoneRaw = \App\Models\Setting::get('phone', '+880 1721-551970');
    $footerWaDigits = preg_replace('/\D+/', '', (string) $footerPhoneRaw) ?? '';
    if (str_starts_with($footerWaDigits, '01') && strlen($footerWaDigits) === 11) {
        $footerWaDigits = '88'.$footerWaDigits;
    }
    $footerWaUrl = $footerWaDigits !== '' ? 'https://wa.me/'.$footerWaDigits : '#';
    $footerFbUrl = \App\Models\Setting::get('facebook_url', '#');
    $footerIgUrl = \App\Models\Setting::get('instagram_url', '#');
    $footerTiktokUrl = \App\Models\Setting::get('tiktok_url', $footerFbUrl ?: '#');
    $footerYoutubeUrl = \App\Models\Setting::get('youtube_url', $footerFbUrl ?: '#');
@endphp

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
                    <p>📞 {{ $footerPhoneRaw }} (Daily 10 AM - 10 PM)</p>
                    <p>✉️ {{ \App\Models\Setting::get('email', 'support@moutoshihandbag.shop') }}</p>
                </div>

                <!-- Bank & MFS Mobile Banking Payment Icons -->
                <div class="pt-4">
                    <span class="block text-[10px] font-bold tracking-[0.2em] uppercase text-[#e5c78e] mb-3">
                        WE ACCEPT — MFS &amp; BANK PAYMENTS
                    </span>
                    <div class="flex flex-wrap items-center gap-2 max-w-md" role="list" aria-label="Accepted Mobile Banking and Bank Payment Methods">
                        <!-- bKash -->
                        <span role="listitem" title="bKash Mobile Banking" class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-sm bg-[#E2136E] text-white shadow-xs">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M3 5l9 7-3.2 1.8L3 5zm9 7l9-4-6.4 6.8L12 12zm-3.2 1.8L12 12l2.6 2.8-5.8 5.2 0-6.2z" fill="#ffffff"/>
                            </svg>
                            <span class="text-[11px] font-extrabold tracking-tight leading-none">bKash</span>
                        </span>

                        <!-- Nagad -->
                        <span role="listitem" title="Nagad Mobile Banking" class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-sm bg-gradient-to-r from-[#F6921E] to-[#ED1C24] text-white shadow-xs">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" fill="#ffffff" fill-opacity="0.22"/>
                                <path d="M8.5 16.5V7.8l7 8.7V7.8" stroke="#ffffff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span class="text-[11px] font-extrabold tracking-tight leading-none">Nagad</span>
                        </span>

                        <!-- Rocket (DBBL) -->
                        <span role="listitem" title="Rocket (Dutch-Bangla Bank)" class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-sm bg-[#8C3494] text-white shadow-xs">
                            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M14.5 3.5c3.5 0 6 2.5 6 6 0 3.2-2.6 6.2-6.5 9.2l-3.2-3.2c3-3.9 6-6.5 3.7-12z" fill="#ffffff"/>
                                <path d="M9.5 14.5L5 19l1.8-5.2 2.7.7z" fill="#f7d288"/>
                            </svg>
                            <span class="text-[11px] font-extrabold tracking-tight leading-none">Rocket</span>
                        </span>

                        <!-- Upay -->
                        <span role="listitem" title="Upay Mobile Banking" class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-sm bg-[#00529B] text-white shadow-xs">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#FFD200] inline-block shrink-0" aria-hidden="true"></span>
                            <span class="text-[11px] font-extrabold tracking-tight leading-none">upay</span>
                        </span>

                        <!-- VISA -->
                        <span role="listitem" title="Visa Card" class="inline-flex items-center justify-center h-8 px-2.5 rounded-sm bg-white border border-neutral-200 shadow-xs">
                            <svg class="h-3.5 w-10" viewBox="0 0 48 16" fill="none" aria-hidden="true">
                                <text x="2" y="13.5" fill="#1A1F71" font-family="Arial, sans-serif" font-weight="900" font-style="italic" font-size="15" letter-spacing="0.5">VISA</text>
                            </svg>
                        </span>

                        <!-- Mastercard -->
                        <span role="listitem" title="Mastercard" class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-sm bg-white border border-neutral-200 shadow-xs">
                            <svg class="w-6 h-4 shrink-0" viewBox="0 0 28 18" fill="none" aria-hidden="true">
                                <circle cx="10" cy="9" r="7" fill="#EB001B"/>
                                <circle cx="18" cy="9" r="7" fill="#F79E1B" fill-opacity="0.9"/>
                            </svg>
                            <span class="text-[10px] font-extrabold text-neutral-900 tracking-tight leading-none">Master</span>
                        </span>

                        <!-- AMEX -->
                        <span role="listitem" title="American Express" class="inline-flex items-center justify-center h-8 px-2.5 rounded-sm bg-[#2E77BC] text-white shadow-xs">
                            <span class="text-[10px] font-black tracking-wider leading-none">AMEX</span>
                        </span>

                        <!-- Bank Transfer -->
                        <span role="listitem" title="Bank Transfer (BEFTN / NPSB)" class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-sm bg-emerald-700 text-white shadow-xs">
                            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M4 10l8-6 8 6M6 10v8m4-8v8m4-8v8m4-8v8M3 18h18"/>
                            </svg>
                            <span class="text-[10px] font-bold uppercase tracking-wide leading-none">Bank</span>
                        </span>

                        <!-- Cash on Delivery -->
                        <span role="listitem" title="Cash on Delivery" class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-sm bg-[#2b2b2b] border border-[#c9a66b]/70 text-[#f5d084] shadow-xs">
                            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="2" y="6" width="20" height="12" rx="2"/>
                                <circle cx="12" cy="12" r="2.5"/>
                            </svg>
                            <span class="text-[10px] font-bold uppercase tracking-wide leading-none">COD</span>
                        </span>
                    </div>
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
                    <li><a href="{{ route('hoodies.studio') }}" class="text-[#e5c78e] hover:text-white transition font-semibold">Custom Name Hoodies</a></li>
                    <li><a href="{{ route('shop.index', 'shoulder-bags') }}" class="hover:text-white transition">Shoulder Bags</a></li>
                    <li><a href="{{ route('shop.index', 'crossbody-bags') }}" class="hover:text-white transition">Crossbody Bags</a></li>
                    <li><a href="{{ route('page.about') }}" class="hover:text-white transition">Our Story (About Us)</a></li>
                    <li><a href="{{ route('page.founder') }}" class="hover:text-white transition">Meet Founder &amp; CEO</a></li>
                    <li><a href="{{ route('blog.index') }}" class="hover:text-white transition">Bag Talks Journal</a></li>
                    <li><a href="{{ route('page.b2b') }}" class="text-[#e5c78e] hover:text-white transition">Corporate &amp; B2B</a></li>
                    <li><a href="{{ route('customer.login') }}" class="hover:text-white transition">My Account</a></li>
                </ul>
            </div>

            <!-- Newsletter Subscription & Colorful Social Links -->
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

                <!-- Colorful Official Brand Social Icons -->
                <div class="pt-3">
                    <span class="block text-[10px] font-bold tracking-[0.2em] uppercase text-neutral-300 mb-3">
                        FOLLOW US
                    </span>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <!-- Facebook (Official #1877F2) -->
                        <a href="{{ $footerFbUrl }}" target="_blank" rel="noopener noreferrer"
                           aria-label="Follow Moutoshi Handbag on Facebook" title="Facebook"
                           class="w-9 h-9 rounded-full bg-[#1877F2] text-white flex items-center justify-center shadow-sm hover:scale-110 transition-transform">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M22.675 0h-21.35C.597 0 0 .597 0 1.326v21.348C0 23.403.597 24 1.326 24h11.495v-9.294H9.692v-3.622h3.129V8.413c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12V24h6.116C23.403 24 24 23.403 24 22.674V1.326C24 .597 23.403 0 22.675 0z" opacity="0"/>
                                <path d="M15.12 5.32H17V2.14A26.11 26.11 0 0 0 14.26 2c-2.72 0-4.58 1.66-4.58 4.7v2.62H6.61v3.56h3.07V22h3.68v-9.12h3.06l.46-3.56h-3.52V7.05c0-1.05.29-1.73 1.76-1.73z"/>
                            </svg>
                        </a>

                        <!-- Instagram (Official Multi-Color Gradient) -->
                        <a href="{{ $footerIgUrl }}" target="_blank" rel="noopener noreferrer"
                           aria-label="Follow Moutoshi Handbag on Instagram" title="Instagram"
                           class="w-9 h-9 rounded-full text-white flex items-center justify-center shadow-sm hover:scale-110 transition-transform"
                           style="background: radial-gradient(circle at 30% 107%, #fdf497 0%, #fdf497 5%, #fd5949 45%, #d6249f 60%, #285AEB 90%);">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                            </svg>
                        </a>

                        <!-- WhatsApp (Official #25D366) -->
                        <a href="{{ $footerWaUrl }}" target="_blank" rel="noopener noreferrer"
                           aria-label="Chat with Moutoshi Handbag on WhatsApp" title="WhatsApp"
                           class="w-9 h-9 rounded-full bg-[#25D366] text-white flex items-center justify-center shadow-sm hover:scale-110 transition-transform">
                            <svg class="w-4.5 h-4.5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12.031 2C6.498 2 2 6.498 2 12.031c0 1.766.462 3.49 1.337 5.012L2 22l5.086-1.333a9.978 9.978 0 0 0 4.945 1.307h.004c5.532 0 10.03-4.498 10.03-10.031C22.065 6.498 17.563 2 12.031 2zm5.847 14.236c-.246.693-1.44 1.326-1.99 1.404-.508.073-1.152.104-1.858-.118-.428-.136-.978-.317-1.685-.622-2.967-1.281-4.904-4.277-5.052-4.474-.148-.197-1.206-1.605-1.206-3.061s.764-2.172 1.034-2.468c.271-.296.591-.37.788-.37.197 0 .394.002.567.01.182.009.427-.069.668.51.246.591.838 2.047.912 2.195.074.148.123.32.025.518-.099.197-.148.32-.296.493-.148.172-.311.385-.444.518-.148.148-.302.309-.13.605.172.296.768 1.267 1.649 2.053 1.134 1.012 2.091 1.326 2.387 1.474.296.148.468.123.641-.074.172-.197.739-.863.937-1.158.197-.296.394-.246.666-.148.271.099 1.726.814 2.022.962.296.148.493.222.567.345.074.123.074.715-.172 1.408z"/>
                            </svg>
                        </a>

                        <!-- TikTok (Official Cyan + Pink + White) -->
                        <a href="{{ $footerTiktokUrl }}" target="_blank" rel="noopener noreferrer"
                           aria-label="Follow Moutoshi Handbag on TikTok" title="TikTok"
                           class="w-9 h-9 rounded-full bg-black border border-neutral-700 flex items-center justify-center shadow-sm hover:scale-110 transition-transform">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M16.5 3.5a4.8 4.8 0 0 0 3.5 1.7v3a7.6 7.6 0 0 1-3.5-.9v6.7a5.5 5.5 0 1 1-5.5-5.5c.4 0 .8.05 1.2.15v3.1a2.5 2.5 0 1 0 1.8 2.4V3.5h2.5z" transform="translate(-0.7 -0.6)" fill="#25F4EE"/>
                                <path d="M16.5 3.5a4.8 4.8 0 0 0 3.5 1.7v3a7.6 7.6 0 0 1-3.5-.9v6.7a5.5 5.5 0 1 1-5.5-5.5c.4 0 .8.05 1.2.15v3.1a2.5 2.5 0 1 0 1.8 2.4V3.5h2.5z" transform="translate(0.7 0.6)" fill="#FE2C55"/>
                                <path d="M16.5 3.5a4.8 4.8 0 0 0 3.5 1.7v3a7.6 7.6 0 0 1-3.5-.9v6.7a5.5 5.5 0 1 1-5.5-5.5c.4 0 .8.05 1.2.15v3.1a2.5 2.5 0 1 0 1.8 2.4V3.5h2.5z" fill="#ffffff"/>
                            </svg>
                        </a>

                        <!-- YouTube (Official #FF0000) -->
                        <a href="{{ $footerYoutubeUrl }}" target="_blank" rel="noopener noreferrer"
                           aria-label="Follow Moutoshi Handbag on YouTube" title="YouTube"
                           class="w-9 h-9 rounded-full bg-[#FF0000] text-white flex items-center justify-center shadow-sm hover:scale-110 transition-transform">
                            <svg class="w-4.5 h-4.5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>

        </div>

        <!-- Bottom Footer (Copyright & Verified Trust Line) -->
        <div class="pt-8 flex flex-col md:flex-row items-center justify-between text-xs text-neutral-300 font-light gap-4">
            <p>© {{ date('Y') }} Moutoshi Handbag Bangladesh. All rights reserved. Handbag Haven.</p>
            <div class="flex flex-wrap items-center gap-2 text-neutral-200 text-[11px] font-medium uppercase tracking-wider">
                <span class="px-2.5 py-1 bg-neutral-900 border border-neutral-800 rounded-sm">🔒 100% Secure Checkout</span>
                <span class="px-2.5 py-1 bg-neutral-900 border border-neutral-800 rounded-sm">🚚 Nationwide Delivery</span>
            </div>
        </div>

    </div>
</footer>
