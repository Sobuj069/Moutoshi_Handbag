@extends('admin.layouts.admin')

@section('title', 'Store Settings')
@section('header_title', 'Store & Delivery Settings')

@section('content')

    <div class="max-w-4xl bg-white border border-neutral-200 rounded-xs shadow-2xs p-4 sm:p-6 lg:p-8">
        <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" autocomplete="off" class="space-y-8">
            @csrf

            <!-- 1. Store Identity -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900 font-sans pb-3 border-b border-neutral-200 mb-4">
                    1. STORE INFORMATION
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Store Name</label>
                        <input type="text" name="site_name" value="{{ $settings['site_name'] ?? 'Moutoshi Handbag' }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Store Tagline / Title</label>
                        <input type="text" name="site_tagline" value="{{ $settings['site_tagline'] ?? 'Handbag Haven | Discover your style with the perfect accessory for every occasion' }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Customer Care Phone</label>
                        <input type="text" name="phone" value="{{ $settings['phone'] ?? '+880 1711-000000' }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Support Email</label>
                        <input type="email" name="email" value="{{ $settings['email'] ?? 'support@moutoshihandbag.shop' }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Physical Store / Office Address</label>
                        <input type="text" name="address" value="{{ $settings['address'] ?? 'Dhaka, Bangladesh' }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>
                </div>
            </div>

            <!-- 2. Delivery Rates -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900 font-sans pb-3 border-b border-neutral-200 mb-4">
                    2. SHIPPING CHARGES & THRESHOLDS (BANGLADESH)
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Inside Dhaka Rate (৳)</label>
                        <input type="number" step="1" name="delivery_inside_dhaka" value="{{ $settings['delivery_inside_dhaka'] ?? 80 }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Outside Dhaka Rate (৳)</label>
                        <input type="number" step="1" name="delivery_outside_dhaka" value="{{ $settings['delivery_outside_dhaka'] ?? 130 }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Free Delivery Min Spend (৳) [0 = Disable]</label>
                        <input type="number" step="1" name="free_delivery_threshold" value="{{ $settings['free_delivery_threshold'] ?? 0 }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>
                </div>
            </div>

            <!-- 3. Announcement Bar -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900 font-sans pb-3 border-b border-neutral-200 mb-4">
                    3. TOP ANNOUNCEMENT BAR MESSAGES
                </h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Announcement Message 1</label>
                        <input type="text" name="announcement_1" value="{{ $settings['announcement_1'] ?? 'No Tricks, Just BOO-tiful Deals 👻 | Up to 75% Off' }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Announcement Message 2</label>
                        <input type="text" name="announcement_2" value="{{ $settings['announcement_2'] ?? 'Free Delivery on prepaid orders over ৳2,500' }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Announcement Message 3</label>
                        <input type="text" name="announcement_3" value="{{ $settings['announcement_3'] ?? 'Cash On Delivery Available All Over Bangladesh 🇧🇩' }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>
                </div>
            </div>

            <!-- 4. Social Links -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900 font-sans pb-3 border-b border-neutral-200 mb-4">
                    4. SOCIAL MEDIA
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Facebook URL</label>
                        <input type="url" name="facebook_url" value="{{ $settings['facebook_url'] ?? 'https://www.facebook.com/profile.php?id=61559952171891' }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Instagram URL</label>
                        <input type="url" name="instagram_url" value="{{ $settings['instagram_url'] ?? 'https://instagram.com/moutoshihandbag' }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                    </div>
                </div>
            </div>

            <!-- 5. Pathao Courier API Settings -->
            <div id="pathao-section" class="bg-neutral-50 border border-neutral-300 p-6 rounded-xs">
                <div class="flex flex-col sm:flex-row justify-between sm:items-center pb-3 border-b border-neutral-200 mb-4 gap-2">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900 font-sans flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-red-600"></span>
                            5. PATHAO COURIER API CONFIGURATION (পাঠাও ডেলিভারি ইন্টিগ্রেশন)
                        </h3>
                        <p class="text-[11px] text-neutral-500 mt-0.5">
                            Connect your Pathao Merchant API to dispatch orders directly to Pathao Courier with 1-click.
                        </p>
                    </div>
                    <span class="px-2.5 py-1 text-[10px] font-bold uppercase rounded-xs {{ !empty($settings['pathao_client_id']) ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-amber-100 text-amber-800 border border-amber-200' }}">
                        {{ !empty($settings['pathao_client_id']) ? '✓ Configured' : '⚠ Not Configured' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                            Environment (পরিবেশ) *
                        </label>
                        <select name="pathao_environment" id="pathao_env_select" class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black">
                            <option value="sandbox" {{ ($settings['pathao_environment'] ?? 'sandbox') === 'sandbox' ? 'selected' : '' }}>
                                Sandbox / Testing (courier-api-sandbox.pathao.com)
                            </option>
                            <option value="production" {{ ($settings['pathao_environment'] ?? '') === 'production' ? 'selected' : '' }}>
                                Production / Live (api-hermes.pathao.com)
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                            Store ID (পাঠাও স্টোর আইডি)
                        </label>
                        <input type="number" name="pathao_store_id" id="pathao_store_input" value="{{ $settings['pathao_store_id'] ?? '' }}"
                               placeholder="e.g. 12345"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black">
                        <span class="text-[10px] text-neutral-400 mt-1 block">Your default pickup store ID from Pathao merchant panel.</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                            Client ID *
                        </label>
                        <input type="text" name="pathao_client_id" id="pathao_client_id_input" value="{{ $settings['pathao_client_id'] ?? '' }}"
                               autocomplete="off"
                               placeholder="Your Pathao Developer Client ID"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                            Client Secret / Key *
                        </label>
                        <div class="relative">
                            <input type="password" name="pathao_client_secret" id="pathao_client_secret_input" value="{{ $settings['pathao_client_secret'] ?? '' }}"
                                   autocomplete="new-password"
                                   placeholder="Your Pathao Client Secret"
                                   class="w-full text-xs pl-3.5 pr-10 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                            <button type="button" onclick="toggleFieldVisibility('pathao_client_secret_input')"
                                    class="absolute inset-y-0 right-0 px-3 text-neutral-400 hover:text-black text-[11px] font-bold cursor-pointer">👁</button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                            Pathao Merchant Email / Username *
                        </label>
                        <input type="text" name="pathao_client_email" id="pathao_email_input" value="{{ $settings['pathao_client_email'] ?? '' }}"
                               autocomplete="off" data-lpignore="true"
                               placeholder="e.g. merchant@moutoshihandbag.shop"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                            Pathao Account Password *
                        </label>
                        <div class="relative">
                            <input type="password" name="pathao_client_password" id="pathao_password_input" value="{{ $settings['pathao_client_password'] ?? '' }}"
                                   autocomplete="new-password"
                                   placeholder="Your Pathao account password"
                                   class="w-full text-xs pl-3.5 pr-10 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black">
                            <button type="button" onclick="toggleFieldVisibility('pathao_password_input')"
                                    class="absolute inset-y-0 right-0 px-3 text-neutral-400 hover:text-black text-[11px] font-bold cursor-pointer">👁</button>
                        </div>
                    </div>
                </div>

                <!-- Test Connection Trigger & Save Button -->
                <div class="mt-5 pt-4 border-t border-neutral-200 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button type="button" id="btnTestPathao"
                                class="px-4 py-2 bg-neutral-800 text-white text-xs font-bold uppercase tracking-wider hover:bg-black transition rounded-xs flex items-center gap-2 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            Test Connection &amp; Fetch Stores
                        </button>
                        <button type="submit"
                                class="px-4 py-2 bg-[#1c1c1c] text-white text-xs font-bold uppercase tracking-wider hover:bg-black transition rounded-xs cursor-pointer">
                            Save Pathao Settings
                        </button>
                    </div>
                    <span id="testPathaoStatus" class="text-xs font-medium text-neutral-600"></span>
                </div>

                <div id="testPathaoResult" class="hidden mt-3 p-3 text-xs rounded-xs border"></div>
            </div>

            <!-- 6. Google Gemini AI API Settings -->
            <div id="gemini-section" class="bg-neutral-50 border border-neutral-300 p-6 rounded-xs">
                <div class="flex flex-col sm:flex-row justify-between sm:items-center pb-3 border-b border-neutral-200 mb-4 gap-2">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900 font-sans flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-indigo-600 animate-pulse"></span>
                            6. GOOGLE GEMINI AI CONFIGURATION (প্রোডাক্ট অটো-ইমপোর্ট এপিআই)
                        </h3>
                        <p class="text-[11px] text-neutral-500 mt-0.5">
                            Pinterest বা যেকোনো প্রোডাক্ট লিঙ্ক দিলে নাম, ছবি, ক্যাটাগরি, ব্র্যান্ড ও দাম অটো-ফিল করার জন্য Gemini AI Key।
                        </p>
                    </div>
                    <span class="px-2.5 py-1 text-[10px] font-bold uppercase rounded-xs {{ !empty($settings['gemini_api_key']) ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-amber-100 text-amber-800 border border-amber-200' }}">
                        {{ !empty($settings['gemini_api_key']) ? '✓ AI Key Active' : '⚠ Missing Key' }}
                    </span>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                            Google Gemini API Key *
                        </label>
                        <input type="text" name="gemini_api_key" id="gemini_api_key_input" value="{{ $settings['gemini_api_key'] ?? config('services.gemini.api_key', '') }}"
                               placeholder="Enter your Gemini API key (AQ....)"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                        <span class="text-[10px] text-neutral-400 mt-1 block">API Key starting with AQ. (Google AI Studio / Gemini). Multi-model auto fallback enabled.</span>
                    </div>

                    <!-- Test Connection Button -->
                    <div class="pt-3 border-t border-neutral-200 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                        <button type="button" id="btnTestGemini"
                                class="px-4 py-2 bg-neutral-800 text-white text-xs font-bold uppercase tracking-wider hover:bg-black transition rounded-xs flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            Test Gemini AI Connection
                        </button>
                        <span id="testGeminiStatus" class="text-xs font-medium text-neutral-600"></span>
                    </div>

                    <div id="testGeminiResult" class="hidden p-3 text-xs rounded-xs border"></div>
                </div>
            </div>

            <!-- 7. Facebook Page Auto-Sync Settings -->
            <div id="facebook-section" class="bg-blue-50/40 border border-blue-200 p-6 rounded-xs">
                <input type="hidden" name="fb_settings_present" value="1">
                <div class="flex flex-col sm:flex-row justify-between sm:items-center pb-3 border-b border-blue-200/80 mb-4 gap-2">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900 font-sans flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                            7. FACEBOOK PAGE AUTO-SYNC (ফেসবুক থেকে অটো প্রোডাক্ট আপলোড)
                        </h3>
                        <p class="text-[11px] text-neutral-600 mt-0.5">
                            Automatically import new handbag posts &amp; full-resolution photos from your Moutoshi Handbag Facebook Page using Graph API + Gemini AI.
                        </p>
                    </div>
                    <span class="px-2.5 py-1 text-[10px] font-bold uppercase rounded-xs {{ !empty($settings['fb_page_access_token']) ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-amber-100 text-amber-800 border border-amber-200' }}">
                        {{ !empty($settings['fb_page_access_token']) ? '✓ Page Token Active' : '⚠ Missing Token' }}
                    </span>
                </div>

                <div class="space-y-4">
                    <label class="flex items-center gap-3 p-3 bg-white border border-blue-200 rounded-xs cursor-pointer">
                        <input type="checkbox" name="fb_sync_enabled" value="1"
                               {{ ($settings['fb_sync_enabled'] ?? '1') === '1' ? 'checked' : '' }}
                               class="w-4 h-4 rounded-xs text-blue-600 focus:ring-0">
                        <div>
                            <span class="block text-xs font-bold text-neutral-900 uppercase">Enable Automatic Facebook Page Sync</span>
                            <span class="block text-[10px] text-neutral-500">Allow Real-time Webhooks &amp; 5-minute background scheduler to pull new bag posts automatically.</span>
                        </div>
                    </label>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                                Facebook Graph Page ID *
                            </label>
                            <input type="text" name="fb_page_id" id="fb_page_id_input" value="{{ $settings['fb_page_id'] ?? '316458661552447' }}"
                                   placeholder="e.g. 316458661552447"
                                   class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                            <span class="text-[10px] text-neutral-500 mt-1 block">Moutoshi Handbag Graph Page ID (`316458661552447`).</span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                                Meta App ID *
                            </label>
                            <input type="text" name="fb_app_id" id="fb_app_id_input" value="{{ $settings['fb_app_id'] ?? '2115193625848507' }}"
                                   placeholder="Meta App ID"
                                   class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                                Meta App Secret
                            </label>
                            <div class="relative">
                                <input type="password" name="fb_app_secret" id="fb_app_secret_input" value="{{ $settings['fb_app_secret'] ?? '' }}"
                                       autocomplete="new-password"
                                       placeholder="Used for webhook verification & token exchange"
                                       class="w-full text-xs pl-3.5 pr-10 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                                <button type="button" onclick="toggleFieldVisibility('fb_app_secret_input')"
                                        class="absolute inset-y-0 right-0 px-3 text-neutral-400 hover:text-black text-[11px] font-bold cursor-pointer">👁</button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                                Never-Expiring Page Access Token *
                            </label>
                            <div class="relative">
                                <input type="password" name="fb_page_access_token" id="fb_page_token_input" value="{{ $settings['fb_page_access_token'] ?? '' }}"
                                       autocomplete="new-password"
                                       placeholder="EAA..."
                                       class="w-full text-xs pl-3.5 pr-10 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                                <button type="button" onclick="toggleFieldVisibility('fb_page_token_input')"
                                        class="absolute inset-y-0 right-0 px-3 text-neutral-400 hover:text-black text-[11px] font-bold cursor-pointer">👁</button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                                Post Filter Mode
                            </label>
                            <select name="fb_filter_mode" id="fb_filter_mode_select" class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black">
                                <option value="product_only" {{ ($settings['fb_filter_mode'] ?? 'product_only') === 'product_only' ? 'selected' : '' }}>
                                    🤖 AI Smart Filter (Only Handbag/Product Posts)
                                </option>
                                <option value="all_posts" {{ ($settings['fb_filter_mode'] ?? '') === 'all_posts' ? 'selected' : '' }}>
                                    📸 Import All Posts with Photos
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                                Imported Product Visibility
                            </label>
                            <select name="fb_default_status" id="fb_default_status_select" class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black">
                                <option value="active" {{ ($settings['fb_default_status'] ?? 'active') === 'active' ? 'selected' : '' }}>
                                    ✅ Active Immediately (Publish Live on Website)
                                </option>
                                <option value="draft" {{ ($settings['fb_default_status'] ?? '') === 'draft' ? 'selected' : '' }}>
                                    ⏸️ Draft (Review &amp; Set Price Before Publishing)
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                                Webhook Verify Token
                            </label>
                            <input type="text" name="fb_webhook_verify_token" value="{{ $settings['fb_webhook_verify_token'] ?? 'moutoshi_fb_verify_2026' }}"
                                   class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                                Webhook Callback URL (For Live HTTPS Site)
                            </label>
                            <input type="text" readonly value="{{ url('/webhooks/facebook') }}"
                                   onclick="this.select(); document.execCommand('copy');"
                                   title="Click to copy"
                                   class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-neutral-100 text-neutral-700 font-mono cursor-pointer">
                            <span class="text-[10px] text-neutral-500 mt-1 block">Subscribe to <strong>Page → feed</strong> in Meta Webhooks for instant real-time sync.</span>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="pt-3 border-t border-blue-200/80 flex flex-wrap items-center gap-3">
                        <button type="button" id="btnTestFacebook"
                                class="px-4 py-2 bg-neutral-800 text-white text-xs font-bold uppercase tracking-wider hover:bg-black transition rounded-xs flex items-center gap-2 cursor-pointer">
                            Test Facebook Connection
                        </button>
                        <button type="button" id="btnSyncFacebookNow"
                                class="px-4 py-2 bg-blue-700 text-white text-xs font-bold uppercase tracking-wider hover:bg-blue-600 transition rounded-xs flex items-center gap-2 cursor-pointer">
                            📘 Sync New Posts Now
                        </button>
                        <span id="fbSyncStatus" class="text-xs font-medium text-neutral-700"></span>
                    </div>

                    <div id="fbSyncResult" class="hidden p-3 text-xs rounded-xs border"></div>

                    <!-- Optional Token Exchanger Helper -->
                    <details class="bg-white border border-blue-200/80 rounded-xs p-3 text-xs">
                        <summary class="cursor-pointer font-bold text-blue-900 uppercase tracking-wider text-[11px]">
                            🔄 Convert a Short-Lived User Token → Never-Expiring Page Token
                        </summary>
                        <div class="mt-3 flex flex-col sm:flex-row gap-2">
                            <input type="text" id="fb_short_user_token_input" placeholder="Paste short-lived Graph API Explorer token here..."
                                   class="flex-1 text-xs px-3 py-2 border border-neutral-300 rounded-xs font-mono">
                            <button type="button" id="btnExchangeFbToken"
                                    class="px-4 py-2 bg-blue-800 hover:bg-blue-700 text-white text-xs font-bold uppercase rounded-xs shrink-0 cursor-pointer">
                                Exchange &amp; Save Forever
                            </button>
                        </div>
                    </details>

                    @if(!empty($fbSyncLogs) && $fbSyncLogs->count() > 0)
                        <div class="bg-white border border-neutral-200 rounded-xs overflow-hidden">
                            <div class="px-3.5 py-2 bg-neutral-100 border-b border-neutral-200 text-[10px] font-bold uppercase tracking-wider text-neutral-700">
                                Recent Facebook Sync History
                            </div>
                            <div class="divide-y divide-neutral-100 max-h-52 overflow-y-auto text-[11px]">
                                @foreach($fbSyncLogs as $log)
                                    <div class="px-3.5 py-2 flex items-center justify-between gap-3">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                <span class="shrink-0 inline-block px-1.5 py-0.2 rounded-xs font-bold uppercase text-[9px]
                                                    {{ $log->status === 'imported' ? 'bg-green-100 text-green-800' : ($log->status === 'skipped' ? 'bg-neutral-200 text-neutral-700' : 'bg-red-100 text-red-800') }}">
                                                    {{ $log->status }}
                                                </span>
                                                <span class="font-medium text-neutral-800 truncate block">{{ $log->caption_excerpt ?: $log->fb_post_id }}</span>
                                            </div>
                                            <span class="block text-[10px] text-neutral-500 truncate">{{ $log->reason }}</span>
                                        </div>
                                        @if($log->product)
                                            <a href="{{ route('admin.products.edit', $log->product->id) }}" class="text-blue-700 hover:underline font-bold shrink-0">Edit Product</a>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- 8. Media & Storage Fix -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900 font-sans pb-3 border-b border-neutral-200 mb-4 flex items-center justify-between">
                    <span>8. STORAGE & IMAGE SYNC (cPanel ও হোস্টিং মিডিয়া সমাধান)</span>
                    <span class="text-[10px] text-emerald-700 bg-emerald-50 px-2 py-0.5 border border-emerald-200 rounded-full font-bold">1-Click Fix</span>
                </h3>
                <div class="bg-neutral-50 p-4 border border-neutral-200 rounded-xs space-y-3">
                    <p class="text-xs text-neutral-600">
                        cPanel বা শেয়ার্ড হোস্টিং-এ প্রোডাক্টের ছবি বা ব্যানার না দেখা গেলে (Symlink নিষ্ক্রিয় থাকলে) নিচের বাটনে ক্লিক করুন। এটি স্টোরেজের সব ছবি সরাসরি পাবলিক ডিরেক্টরিতে সিঙ্ক করে দেবে।
                    </p>
                    <div class="flex items-center gap-3">
                        <button type="button" id="btnSyncStorage"
                                class="px-4 py-2.5 bg-neutral-900 text-white text-xs font-bold uppercase tracking-wider hover:bg-black transition rounded-xs flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                            Sync Images & Fix Storage Now
                        </button>
                        <span id="syncStorageStatus" class="text-xs font-medium text-neutral-600"></span>
                    </div>
                    <div id="syncStorageResult" class="hidden p-3 text-xs rounded-xs border"></div>
                </div>
            </div>

            <!-- 9. Courier Fraud Checker (Direct Pathao + Steadfast + Optional BD Courier / FraudBD) -->
            <div id="fraud-section" class="bg-amber-50/40 border border-amber-200 p-6 rounded-xs space-y-4">
                <input type="hidden" name="fraud_settings_present" value="1">
                @php
                    $pathaoCredsReady = !empty($settings['pathao_client_email']) && !empty($settings['pathao_client_password']) && (($settings['pathao_fraud_check_enabled'] ?? '1') === '1');
                    $steadfastReady = !empty($settings['steadfast_api_key']) && !empty($settings['steadfast_secret_key']);
                    $fraudAnyActive = $pathaoCredsReady || $steadfastReady || !empty($settings['bdcourier_api_key']) || !empty($settings['fraudbd_api_key']);
                @endphp
                <div class="flex flex-col sm:flex-row justify-between sm:items-center pb-3 border-b border-amber-200/80 gap-2">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900 font-sans flex items-center gap-2">
                            <span>🛡️</span>
                            9. PATHAO &amp; STEADFAST FRAUD CHECKER API (কুরিয়ার ফ্রড চেকার)
                        </h3>
                        <p class="text-[11px] text-neutral-600 mt-0.5">
                            সরাসরি <strong>Pathao Merchant</strong> ও <strong>Steadfast Official API</strong> (এবং চাইলে BD Courier / FraudBD) ব্যবহার করে কাস্টমারের ডেলিভারি ও ক্যান্সেল হিস্ট্রি চেক করুন।
                        </p>
                    </div>
                    <span class="px-2.5 py-1 text-[10px] font-bold uppercase rounded-xs {{ $fraudAnyActive ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-neutral-100 text-neutral-700 border border-neutral-200' }}">
                        {{ $fraudAnyActive ? '✓ Courier Fraud Check Ready' : 'Local Mode Only' }}
                    </span>
                </div>

                <!-- Direct Pathao + Direct Steadfast -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 bg-white border border-amber-200/80 rounded-xs space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-red-700 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-red-600"></span>
                                Pathao Direct Check
                            </span>
                            <label class="flex items-center gap-1.5 text-[11px] font-bold cursor-pointer">
                                <input type="checkbox" name="pathao_fraud_check_enabled" id="pathao_fraud_enabled_input" value="1"
                                       {{ ($settings['pathao_fraud_check_enabled'] ?? '1') === '1' ? 'checked' : '' }} class="w-4 h-4">
                                <span>Enable Pathao Check</span>
                            </label>
                        </div>
                        <p class="text-[11px] text-neutral-600 leading-relaxed">
                            উপরের <strong>Section 5 (Pathao Courier API)</strong>-এ দেওয়া আপনার Pathao Merchant Email &amp; Password দিয়েই সরাসরি <code>merchant.pathao.com</code> থেকে কাস্টমারের Pathao সাকসেস রেট চেক করে (আলাদা চাবি লাগবে না)।
                        </p>
                        <div class="text-[11px] font-semibold {{ $pathaoCredsReady ? 'text-emerald-700' : 'text-amber-700' }}">
                            {{ $pathaoCredsReady ? '✓ Using Section 5 Pathao Merchant Credentials' : '⚠ Section 5-এ Pathao Email ও Password দিন' }}
                        </div>
                    </div>

                    <div class="p-4 bg-white border border-amber-200/80 rounded-xs space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-emerald-800 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                Steadfast Direct Fraud API (Free)
                            </span>
                            @if($steadfastReady)
                                <span class="text-[10px] font-bold text-emerald-700">✓ Connected</span>
                            @endif
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-neutral-700 mb-1">Steadfast API Key</label>
                            <input type="text" name="steadfast_api_key" id="steadfast_api_key_input" value="{{ $settings['steadfast_api_key'] ?? '' }}"
                                   autocomplete="off" placeholder="From Steadfast → Dashboard → API"
                                   class="w-full text-xs px-3 py-2 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-neutral-700 mb-1">Steadfast Secret Key</label>
                            <div class="relative">
                                <input type="password" name="steadfast_secret_key" id="steadfast_secret_key_input" value="{{ $settings['steadfast_secret_key'] ?? '' }}"
                                       autocomplete="new-password" placeholder="Steadfast Secret-Key"
                                       class="w-full text-xs pl-3 pr-9 py-2 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                                <button type="button" onclick="toggleFieldVisibility('steadfast_secret_key_input')"
                                        class="absolute inset-y-0 right-0 px-2.5 text-neutral-400 hover:text-black text-[11px] font-bold cursor-pointer">👁</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Optional Multi-Courier Aggregators -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                            FraudBD API Key <span class="text-neutral-400 font-normal normal-case">(Optional — fraudbd.com)</span>
                        </label>
                        <div class="relative">
                            <input type="password" name="fraudbd_api_key" id="fraudbd_api_key_input" value="{{ $settings['fraudbd_api_key'] ?? '' }}"
                                   autocomplete="new-password" placeholder="Optional fraudbd.com API key..."
                                   class="w-full text-xs pl-3.5 pr-10 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                            <button type="button" onclick="toggleFieldVisibility('fraudbd_api_key_input')"
                                    class="absolute inset-y-0 right-0 px-3 text-neutral-400 hover:text-black text-[11px] font-bold cursor-pointer">👁</button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                            BD Courier Bearer Key <span class="text-neutral-400 font-normal normal-case">(Optional — bdcourier.com)</span>
                        </label>
                        <div class="relative">
                            <input type="password" name="bdcourier_api_key" id="bdcourier_api_key_input" value="{{ $settings['bdcourier_api_key'] ?? '' }}"
                                   autocomplete="new-password" placeholder="Optional bdcourier.com Bearer key..."
                                   class="w-full text-xs pl-3.5 pr-10 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                            <button type="button" onclick="toggleFieldVisibility('bdcourier_api_key_input')"
                                    class="absolute inset-y-0 right-0 px-3 text-neutral-400 hover:text-black text-[11px] font-bold cursor-pointer">👁</button>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-amber-200/80">
                    <input type="text" id="fraud_test_phone_input" value="01712345678" placeholder="Test phone: 01XXXXXXXXX"
                           class="text-xs px-3 py-2 border border-neutral-300 bg-white rounded-xs font-mono w-44">
                    <button type="button" id="btnTestFraudChecker"
                            class="px-4 py-2 bg-neutral-800 hover:bg-black text-white text-xs font-bold uppercase tracking-wider rounded-xs cursor-pointer">
                        🛡️ Test Pathao &amp; Steadfast Fraud Checker
                    </button>
                    <span id="testFraudStatus" class="text-xs font-medium text-neutral-600"></span>
                </div>

                <div id="testFraudResult" class="hidden p-3 text-xs rounded-xs border"></div>
            </div>

            <!-- 9. Gmail SMTP Configuration for Customer OTP Verification -->
            <div id="gmail-smtp-section" class="bg-blue-50/40 border border-blue-200 p-6 rounded-xs space-y-4">
                <div class="flex flex-col sm:flex-row justify-between sm:items-center pb-3 border-b border-blue-200 gap-2">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900 font-sans flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                            9. GMAIL SMTP VERIFICATION EMAIL (কাস্টমার লগইন OTP ইমেইল)
                        </h3>
                        <p class="text-[11px] text-neutral-600 mt-0.5">
                            কাস্টমাররা লগইন করার সময় তাদের Gmail-এ ৬ সংখ্যার ভেরিফিকেশন কোড পাঠানোর জন্য আপনার Gmail এবং Google App Password বসান।
                        </p>
                    </div>
                    @php
                        $mailReady = (($settings['mail_provider'] ?? 'smtp') === 'brevo')
                            ? (!empty($settings['mail_username']) && !empty($settings['brevo_api_key']))
                            : (!empty($settings['mail_username']) && !empty($settings['mail_password']));
                    @endphp
                    <span class="px-2.5 py-1 text-[10px] font-bold uppercase rounded-xs {{ $mailReady ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-amber-100 text-amber-800 border border-amber-200' }}">
                        {{ $mailReady ? '✓ Email Delivery Active' : '⚠ Not Configured' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-3">
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Email Delivery Method</label>
                        <select name="mail_provider" id="mail_provider_input" class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-semibold">
                            <option value="smtp" {{ ($settings['mail_provider'] ?? 'smtp') === 'smtp' ? 'selected' : '' }}>
                                Gmail SMTP (IPv4 Forced + Auto Port 587 / 465 Fallback)
                            </option>
                            <option value="brevo" {{ ($settings['mail_provider'] ?? '') === 'brevo' ? 'selected' : '' }}>
                                Brevo HTTPS API (Port 443 — Free 300/day, Never Blocked by Hosting Firewall)
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">SMTP Host</label>
                        <input type="text" name="mail_host" id="mail_host_input" value="{{ $settings['mail_host'] ?? 'smtp.gmail.com' }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">SMTP Port</label>
                        <input type="number" name="mail_port" id="mail_port_input" value="{{ $settings['mail_port'] ?? 587 }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Encryption</label>
                        <select name="mail_encryption" id="mail_encryption_input" class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black">
                            <option value="tls" {{ ($settings['mail_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' }}>TLS (Port 587 — Auto Fallback 465)</option>
                            <option value="ssl" {{ ($settings['mail_encryption'] ?? '') === 'ssl' ? 'selected' : '' }}>SSL (Port 465 — Auto Fallback 587)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Sender Gmail Address *</label>
                        <input type="email" name="mail_username" id="mail_username_input" value="{{ $settings['mail_username'] ?? '' }}"
                               placeholder="yourstore@gmail.com"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Gmail 16-Digit App Password</label>
                        <div class="relative">
                            <input type="password" name="mail_password" id="mail_password_input" value="{{ $settings['mail_password'] ?? '' }}"
                                   autocomplete="new-password"
                                   placeholder="xxxx xxxx xxxx xxxx"
                                   class="w-full text-xs pl-3.5 pr-10 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                            <button type="button" onclick="toggleFieldVisibility('mail_password_input')"
                                    class="absolute inset-y-0 right-0 px-3 text-neutral-400 hover:text-black text-[11px] font-bold cursor-pointer">👁</button>
                        </div>
                        <span class="text-[10px] text-neutral-500 mt-1 block">Required when using Gmail SMTP</span>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Brevo API Key (If using Brevo HTTPS)</label>
                        <div class="relative">
                            <input type="password" name="brevo_api_key" id="brevo_api_key_input" value="{{ $settings['brevo_api_key'] ?? '' }}"
                                   autocomplete="new-password"
                                   placeholder="xkeysib-..."
                                   class="w-full text-xs pl-3.5 pr-10 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                            <button type="button" onclick="toggleFieldVisibility('brevo_api_key_input')"
                                    class="absolute inset-y-0 right-0 px-3 text-neutral-400 hover:text-black text-[11px] font-bold cursor-pointer">👁</button>
                        </div>
                        <span class="text-[10px] text-neutral-500 mt-1 block">Free at brevo.com → SMTP &amp; API → API Keys</span>
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">From Name</label>
                        <input type="text" name="mail_from_name" id="mail_from_name_input" value="{{ $settings['mail_from_name'] ?? 'Moutoshi Handbag' }}"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black">
                        <input type="hidden" name="mail_from_address" id="mail_from_address_input" value="{{ $settings['mail_from_address'] ?? ($settings['mail_username'] ?? '') }}">
                    </div>
                    <div class="md:col-span-3 p-3.5 bg-white border border-blue-200/80 rounded-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <input type="hidden" name="admin_alert_settings_present" value="1">
                        <div class="flex-1">
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-800 mb-1">Admin New Order Alert Gmail (নতুন অর্ডার এলে আপনার Gmail-এ অটো মেইল)</label>
                            <input type="email" name="admin_order_email" value="{{ $settings['admin_order_email'] ?? ($settings['mail_username'] ?? '') }}"
                                   placeholder="owner@gmail.com (leave blank to use Sender Gmail)"
                                   class="w-full text-xs px-3.5 py-2 border border-neutral-300 bg-white focus:outline-none focus:border-black">
                        </div>
                        <label class="flex items-center gap-2 text-xs font-bold text-neutral-800 cursor-pointer shrink-0 pt-2 md:pt-5">
                            <input type="checkbox" name="admin_order_email_enabled" value="1" {{ ($settings['admin_order_email_enabled'] ?? '1') === '1' ? 'checked' : '' }} class="w-4 h-4">
                            <span>Auto-Email Admin on New Order</span>
                        </label>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-blue-200/80">
                    <input type="email" id="test_mail_to_input" value="{{ $settings['mail_username'] ?? '' }}" placeholder="Recipient Gmail to test"
                           class="text-xs px-3 py-2 border border-neutral-300 bg-white rounded-xs w-60">
                    <button type="button" id="btnTestMail"
                            class="px-4 py-2 bg-neutral-900 hover:bg-black text-white text-xs font-bold uppercase tracking-wider rounded-xs cursor-pointer">
                        ✉ Send Test OTP Email
                    </button>
                    <span id="testMailStatus" class="text-xs font-medium text-neutral-600"></span>
                </div>
                <div id="testMailResult" class="hidden p-3 text-xs rounded-xs border"></div>
            </div>

            <!-- 10. WhatsApp Automatic Order Confirmation Settings -->
            <div id="whatsapp-section" class="bg-emerald-50/40 border border-emerald-200 p-6 rounded-xs space-y-4"
                 x-data="{ waProvider: '{{ $settings['whatsapp_provider'] ?? 'meta_cloud' }}' }">
                <input type="hidden" name="wa_settings_present" value="1">
                <div class="flex flex-col sm:flex-row justify-between sm:items-center pb-3 border-b border-emerald-200 gap-2">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900 font-sans flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
                            10. WHATSAPP AUTOMATIC ORDER NOTIFICATIONS (অর্ডার কনফার্মেশন হোয়াটসঅ্যাপ মেসেজ)
                        </h3>
                        <p class="text-[11px] text-neutral-600 mt-0.5">
                            কাস্টমার অর্ডার করলেই তার দেওয়া নাম্বারের WhatsApp-এ অটোমেটিক অর্ডার কনফার্মেশন মেসেজ পাঠাতে নিচের যেকোনো একটি WhatsApp API কানেক্ট করুন।
                        </p>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-bold cursor-pointer shrink-0">
                        <input type="checkbox" name="whatsapp_enabled" value="1" {{ ($settings['whatsapp_enabled'] ?? '0') === '1' ? 'checked' : '' }} class="w-4 h-4">
                        <span>Enable Auto WhatsApp</span>
                    </label>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">WhatsApp Gateway Provider</label>
                    <select name="whatsapp_provider" id="whatsapp_provider_input" x-model="waProvider"
                            class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-semibold">
                        <option value="meta_cloud">Meta Official WhatsApp Cloud API (developers.facebook.com)</option>
                        <option value="ultramsg">UltraMsg QR WhatsApp Gateway (ultramsg.com — Easy QR Scan)</option>
                        <option value="webhook">Custom WhatsApp HTTP Webhook / BD Gateway (n8n, Make, WaSender, Green-API)</option>
                    </select>
                </div>

                <!-- Meta Cloud API Fields -->
                <div x-show="waProvider === 'meta_cloud'" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">WhatsApp Phone Number ID *</label>
                        <input type="text" name="whatsapp_phone_number_id" id="wa_phone_id_input" value="{{ $settings['whatsapp_phone_number_id'] ?? '' }}"
                               placeholder="e.g. 109876543210987"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Meta Permanent Access Token *</label>
                        <div class="relative">
                            <input type="password" name="whatsapp_access_token" id="wa_access_token_input" value="{{ $settings['whatsapp_access_token'] ?? '' }}"
                                   autocomplete="new-password" placeholder="EAA..."
                                   class="w-full text-xs pl-3.5 pr-10 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                            <button type="button" onclick="toggleFieldVisibility('wa_access_token_input')"
                                    class="absolute inset-y-0 right-0 px-3 text-neutral-400 hover:text-black text-[11px] font-bold cursor-pointer">👁</button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Approved Template Name (Optional)</label>
                        <input type="text" name="whatsapp_template_name" id="wa_template_name_input" value="{{ $settings['whatsapp_template_name'] ?? '' }}"
                               placeholder="e.g. order_confirmation or hello_world"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                        <span class="text-[10px] text-neutral-500 mt-1 block">Meta requires a template for messaging new customers; leave blank for plain text replies.</span>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Template Language Code</label>
                        <input type="text" name="whatsapp_template_lang" id="wa_template_lang_input" value="{{ $settings['whatsapp_template_lang'] ?? 'en_US' }}"
                               placeholder="en_US or bn"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                    </div>
                </div>

                <!-- UltraMsg Fields -->
                <div x-show="waProvider === 'ultramsg'" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">UltraMsg Instance ID *</label>
                        <input type="text" name="whatsapp_instance_id" id="wa_instance_id_input" value="{{ $settings['whatsapp_instance_id'] ?? '' }}"
                               placeholder="e.g. instance12345"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">UltraMsg Token *</label>
                        <div class="relative">
                            <input type="password" name="whatsapp_token" id="wa_token_input" value="{{ $settings['whatsapp_token'] ?? '' }}"
                                   autocomplete="new-password" placeholder="Your UltraMsg token"
                                   class="w-full text-xs pl-3.5 pr-10 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                            <button type="button" onclick="toggleFieldVisibility('wa_token_input')"
                                    class="absolute inset-y-0 right-0 px-3 text-neutral-400 hover:text-black text-[11px] font-bold cursor-pointer">👁</button>
                        </div>
                    </div>
                </div>

                <!-- Custom HTTP Webhook Fields -->
                <div x-show="waProvider === 'webhook'" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Webhook Endpoint URL *</label>
                        <input type="url" name="whatsapp_webhook_url" id="wa_webhook_url_input" value="{{ $settings['whatsapp_webhook_url'] ?? '' }}"
                               placeholder="https://your-whatsapp-gateway/send"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Bearer Token (Optional)</label>
                        <input type="password" name="whatsapp_webhook_token" id="wa_webhook_token_input" value="{{ $settings['whatsapp_webhook_token'] ?? '' }}"
                               autocomplete="new-password" placeholder="Optional API token"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-emerald-200/80">
                    <input type="text" id="test_wa_phone_input" placeholder="Test WhatsApp: 017XXXXXXXX"
                           class="text-xs px-3 py-2 border border-neutral-300 bg-white rounded-xs font-mono w-56">
                    <button type="button" id="btnTestWhatsApp"
                            class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold uppercase tracking-wider rounded-xs cursor-pointer">
                        💬 Send Test WhatsApp
                    </button>
                    <span id="testWaStatus" class="text-xs font-medium text-neutral-600"></span>
                </div>
                <div id="testWaResult" class="hidden p-3 text-xs rounded-xs border"></div>
            </div>

            <!-- 10B. Automatic Phone SMS Order Notifications -->
            <div id="sms-section" class="bg-amber-50/40 border border-amber-200 p-6 rounded-xs space-y-4"
                 x-data="{ smsProvider: '{{ $settings['sms_provider'] ?? 'textbee' }}' }">
                <input type="hidden" name="sms_settings_present" value="1">
                <div class="flex flex-col sm:flex-row justify-between sm:items-center pb-3 border-b border-amber-200 gap-2">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-[0.15em] text-neutral-900 font-sans flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-600"></span>
                            10B. AUTOMATIC PHONE SMS NOTIFICATIONS (অর্ডার করলেই নাম্বারে অটো SMS)
                        </h3>
                        <p class="text-[11px] text-neutral-600 mt-0.5">
                            কাস্টমার অর্ডার করলেই তার মোবাইল নাম্বারে (এবং আপনার অ্যাডমিন নাম্বারে) অটোমেটিক SMS চলে যাবে — <strong>TextBee</strong> দিয়ে নিজের Android ফোনের সিম থেকেই ফ্রি Auto SMS পাঠাতে পারবেন!
                        </p>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-bold cursor-pointer shrink-0">
                        <input type="checkbox" name="sms_enabled" value="1" {{ ($settings['sms_enabled'] ?? '0') === '1' ? 'checked' : '' }} class="w-4 h-4">
                        <span>Enable Auto SMS</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">SMS Gateway Provider</label>
                        <select name="sms_provider" id="sms_provider_input" x-model="smsProvider"
                                class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-semibold">
                            <option value="textbee">TextBee — Free Android SIM SMS (textbee.dev — 300 Free SMS/mo)</option>
                            <option value="bulksmsbd">BulkSMSBD (bulksmsbd.net — BD Paid Gateway)</option>
                            <option value="alpha_sms">Alpha SMS (sms.net.bd)</option>
                            <option value="greenweb">GreenWeb / BDBulkSMS (greenweb.com.bd)</option>
                            <option value="webhook">Custom HTTP SMS Gateway / Webhook</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Admin Alert Phone (অর্ডার এলে আপনার ফোনে SMS/WA)</label>
                        <input type="text" name="admin_order_phone" value="{{ $settings['admin_order_phone'] ?? '' }}"
                               placeholder="e.g. 01721551970 (optional)"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                            <span x-text="smsProvider === 'textbee' ? 'TextBee API Key *' : (smsProvider === 'greenweb' ? 'GreenWeb Token *' : (smsProvider === 'webhook' ? 'Bearer Token (Optional)' : 'SMS API Key *'))"></span>
                        </label>
                        <div class="relative">
                            <input type="password" name="sms_api_key" id="sms_api_key_input" value="{{ $settings['sms_api_key'] ?? '' }}"
                                   autocomplete="new-password" placeholder="Paste your API key / token..."
                                   class="w-full text-xs pl-3.5 pr-10 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                            <button type="button" onclick="toggleFieldVisibility('sms_api_key_input')"
                                    class="absolute inset-y-0 right-0 px-3 text-neutral-400 hover:text-black text-[11px] font-bold cursor-pointer">👁</button>
                        </div>
                    </div>

                    <div x-show="smsProvider === 'textbee'">
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                            TextBee Android Device ID <span class="text-neutral-400 font-normal normal-case">(Optional — uses active phone)</span>
                        </label>
                        <input type="text" name="sms_device_id" id="sms_device_id_input" value="{{ $settings['sms_device_id'] ?? '' }}"
                               placeholder="e.g. 67a1b2c3d4e5f67890123456"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                    </div>

                    <div x-show="smsProvider === 'bulksmsbd' || smsProvider === 'alpha_sms'" x-cloak>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">
                            Sender ID <span x-show="smsProvider === 'bulksmsbd'">*</span>
                        </label>
                        <input type="text" name="sms_sender_id" id="sms_sender_id_input" value="{{ $settings['sms_sender_id'] ?? '' }}"
                               placeholder="e.g. 8809617612345 or MOUTOSHI"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                    </div>

                    <div x-show="smsProvider === 'webhook'" x-cloak>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Custom SMS Webhook URL *</label>
                        <input type="url" name="sms_webhook_url" id="sms_webhook_url_input" value="{{ $settings['sms_webhook_url'] ?? '' }}"
                               placeholder="https://your-sms-gateway/send"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                    </div>
                </div>

                <!-- Quick TextBee Setup Guide -->
                <div x-show="smsProvider === 'textbee'" class="p-3.5 bg-white border border-amber-200/80 rounded-xs text-[11px] text-neutral-700 space-y-1">
                    <p class="font-bold text-neutral-900">📱 TextBee ২-মিনিটে সেটআপ (ফ্রি Android SIM Auto SMS):</p>
                    <ol class="list-decimal list-inside space-y-0.5 leading-relaxed">
                        <li><a href="https://textbee.dev" target="_blank" rel="noopener noreferrer" class="text-blue-700 font-semibold underline">textbee.dev</a>-এ ফ্রি অ্যাকাউন্ট খুলুন এবং ড্যাশবোর্ড থেকে <strong>Android APK</strong> আপনার ফোনে ইনস্টল করুন।</li>
                        <li>অ্যাপ ওপেন করে <strong>SMS Permission Allow</strong> দিন এবং ড্যাশবোর্ডের <strong>QR Code</strong> স্ক্যান করে ফোন কানেক্ট করুন।</li>
                        <li>ড্যাশবোর্ড থেকে <strong>Generate API Key</strong> কপি করে উপরের <strong>TextBee API Key</strong> ঘরে বসান (চাইলে <strong>Device ID</strong>-ও দিতে পারেন)।</li>
                        <li>নিচে আপনার নাম্বার দিয়ে <strong>📱 Send Test SMS</strong> ক্লিক করুন — আপনার ফোনের সিম থেকেই অটো SMS চলে যাবে!</li>
                    </ol>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-amber-200/80">
                    <input type="text" id="test_sms_phone_input" value="{{ $settings['admin_order_phone'] ?? '' }}" placeholder="Test Phone: 017XXXXXXXX"
                           class="text-xs px-3 py-2 border border-neutral-300 bg-white rounded-xs font-mono w-56">
                    <button type="button" id="btnTestSms"
                            class="px-4 py-2 bg-amber-700 hover:bg-amber-800 text-white text-xs font-bold uppercase tracking-wider rounded-xs cursor-pointer">
                        📱 Send Test SMS
                    </button>
                    <span id="testSmsStatus" class="text-xs font-medium text-neutral-600"></span>
                </div>
                <div id="testSmsResult" class="hidden p-3 text-xs rounded-xs border"></div>
            </div>

            <!-- 11. Meta Pixel & Server-Side Conversions API (CAPI) -->
            <div id="meta-capi-section" class="bg-blue-50/40 border border-blue-200 p-6 rounded-xs space-y-4">
                <div class="border-b border-blue-200/80 pb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900">
                            📊 11. META PIXEL &amp; CONVERSIONS API (SERVER-SIDE CAPI)
                        </h3>
                        <p class="text-[11px] text-neutral-600 mt-1">
                            Sends deduplicated <strong>ViewContent</strong>, <strong>AddToCart</strong>, <strong>InitiateCheckout</strong> &amp; <strong>Purchase</strong> events directly from your server to Meta Ads — bypasses iOS &amp; AdBlocker data loss.
                        </p>
                    </div>
                    @if(!empty($settings['seo_fb_pixel_id']) && !empty($settings['meta_capi_access_token']))
                        <span class="px-2.5 py-1 bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px] font-bold uppercase rounded-xs">CAPI ACTIVE</span>
                    @else
                        <span class="px-2.5 py-1 bg-neutral-100 text-neutral-600 border border-neutral-200 text-[10px] font-bold uppercase rounded-xs">NOT CONFIGURED</span>
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Meta Pixel ID *</label>
                        <input type="text" name="seo_fb_pixel_id" id="capi_pixel_id_input" value="{{ $settings['seo_fb_pixel_id'] ?? '' }}"
                               placeholder="e.g. 123456789012345"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">CAPI Access Token *</label>
                        <div class="relative">
                            <input type="password" name="meta_capi_access_token" id="capi_token_input" value="{{ $settings['meta_capi_access_token'] ?? '' }}"
                                   autocomplete="new-password" placeholder="EAA..."
                                   class="w-full text-xs pl-3.5 pr-10 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                            <button type="button" onclick="toggleFieldVisibility('capi_token_input')"
                                    class="absolute inset-y-0 right-0 px-3 text-neutral-400 hover:text-black text-[11px] font-bold cursor-pointer">👁</button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Test Event Code (Optional)</label>
                        <input type="text" name="meta_capi_test_event_code" id="capi_test_code_input" value="{{ $settings['meta_capi_test_event_code'] ?? '' }}"
                               placeholder="e.g. TEST12345 (clear when live)"
                               class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black font-mono">
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-blue-200/80">
                    <button type="button" id="btnTestMetaCapi"
                            class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white text-xs font-bold uppercase tracking-wider rounded-xs cursor-pointer">
                        ⚡ Send Test CAPI Event
                    </button>
                    <span id="testCapiStatus" class="text-xs font-medium text-neutral-600"></span>
                </div>
                <div id="testCapiResult" class="hidden p-3 text-xs rounded-xs border"></div>
            </div>

            <div class="pt-6 border-t border-neutral-200">
                <input type="hidden" name="invoice_design_json" id="hidden_invoice_design_json" value="{{ json_encode($invoiceDesign) }}">
                <input type="hidden" name="courier_label_design_json" id="hidden_courier_label_design_json" value="{{ json_encode($labelDesign) }}">
                <button type="submit" class="px-8 py-3.5 bg-[#1c1c1c] text-white text-xs font-bold uppercase tracking-wider hover:bg-black transition rounded-xs shadow-sm">
                    Save Store Settings
                </button>
            </div>
        </form>
    </div>

    <!-- 12. Invoice Theme & Courier Print Label A-to-Z Visual Designer Studio -->
    <div id="print-design-section"
         x-data="printDesignStudio()"
         class="mt-8 max-w-6xl bg-white border border-neutral-200 rounded-lg shadow-2xs overflow-hidden">
        <div class="px-6 py-4 bg-neutral-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-xs sm:text-sm font-bold uppercase tracking-wider flex items-center gap-2">
                    <span>🎨</span>
                    <span>12. INVOICE THEME &amp; COURIER PRINT LABEL DESIGN STUDIO (A to Z)</span>
                </h3>
                <p class="text-[11px] text-neutral-300 mt-0.5">
                    ইনভয়েস (Print &amp; WhatsApp PNG) এবং কুরিয়ার স্টিকার লেবেল (4×6 Thermal ও A4) — দুটোরই ডিজাইন, কালার, ফন্ট, সাইজ ও টেক্সট নিজের মতো সাজিয়ে সেভ করুন।
                </p>
            </div>
            <div class="inline-flex rounded-md bg-neutral-800 p-1 text-xs shrink-0">
                <button type="button" @click="activeTab = 'invoice'"
                        :class="activeTab === 'invoice' ? 'bg-white text-neutral-900 font-bold' : 'text-neutral-300 hover:text-white'"
                        class="px-3.5 py-1.5 rounded-xs transition cursor-pointer">
                    🧾 Invoice Theme
                </button>
                <button type="button" @click="activeTab = 'label'"
                        :class="activeTab === 'label' ? 'bg-white text-neutral-900 font-bold' : 'text-neutral-300 hover:text-white'"
                        class="px-3.5 py-1.5 rounded-xs transition cursor-pointer">
                    🏷️ Courier Label Design
                </button>
            </div>
        </div>

        <!-- TAB A: INVOICE DESIGN THEME STUDIO -->
        <div x-show="activeTab === 'invoice'" class="grid grid-cols-1 lg:grid-cols-12">
            <!-- Left: Live Visual Invoice Preview -->
            <div class="lg:col-span-5 bg-neutral-100 p-5 border-b lg:border-b-0 lg:border-r border-neutral-200 flex flex-col justify-between gap-4">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Live Invoice Preview (Print + PNG)</span>
                    <span class="px-2 py-0.5 bg-white border border-neutral-300 rounded-xs text-[10px] font-mono text-neutral-700" x-text="invoice.font_family.toUpperCase() + ' • ' + invoice.body_size + 'px'"></span>
                </div>

                <div class="shadow-lg mx-auto w-full transition-all"
                     :style="{
                         background: invoice.surface_bg,
                         color: invoice.text_color,
                         fontFamily: fontMap[invoice.font_family] || fontMap.sans,
                         fontSize: Math.max(9, invoice.body_size - 2) + 'px',
                         padding: Math.max(12, Math.round(invoice.padding_px * 0.6)) + 'px',
                         border: invoice.border_style === 'none' ? '1px dotted #d4d4d8' : (invoice.border_style === 'dashed' ? '1px dashed #9ca3af' : '1px solid #e5e7eb')
                     }">
                    <!-- Header -->
                    <div class="flex items-start justify-between gap-3 pb-3 mb-3"
                         :style="{ borderBottom: '2px solid ' + invoice.accent_color }">
                        <div class="min-w-0">
                            <template x-if="invoice.show_logo">
                                <img src="{{ asset('assets/images/logo.png') }}" alt="Logo"
                                     :style="{ height: Math.max(22, Math.round(invoice.logo_height * 0.72)) + 'px' }"
                                     class="w-auto object-contain">
                            </template>
                            <template x-if="!invoice.show_logo">
                                <div class="font-extrabold text-sm" :style="{ color: invoice.accent_color }" x-text="invoice.store_name"></div>
                            </template>
                            <div x-show="invoice.show_tagline" class="text-[8px] tracking-widest text-neutral-500 mt-1 truncate" x-text="invoice.tagline"></div>
                        </div>
                        <div class="text-left shrink-0">
                            <div class="font-extrabold uppercase tracking-wider"
                                 :style="{ fontSize: Math.max(11, Math.round(invoice.title_size * 0.8)) + 'px', color: invoice.accent_color }"
                                 x-text="invoice.title_text || 'INVOICE'"></div>
                            <div class="text-[9px] text-neutral-500 mb-1">Date: 09 Dec, 2026</div>
                            <div x-show="invoice.show_barcode" class="inline-block bg-white border border-neutral-200 px-1.5 py-0.5 text-center">
                                <div class="h-4 w-20 bg-[repeating-linear-gradient(90deg,#111_0_2px,#fff_2px_4px,#111_4px_5px,#fff_5px_8px)] mx-auto"></div>
                                <div class="font-mono text-[8px] font-bold tracking-wider">MH-F16281</div>
                            </div>
                        </div>
                    </div>

                    <!-- Customer / Store Info -->
                    <div class="grid grid-cols-2 gap-2 text-[9.5px] mb-3">
                        <div>
                            <div class="text-[8px] font-bold uppercase text-neutral-400">Ship To:</div>
                            <div class="font-bold">Farhana Kabir</div>
                            <div class="text-neutral-600">Banani, Dhaka • 01712345678</div>
                            <div x-show="invoice.show_notes" class="text-[8.5px] text-amber-800 mt-0.5">Note: Deliver after 4 PM</div>
                        </div>
                        <div class="text-right">
                            <div x-show="invoice.show_store_info">
                                <div class="text-[8px] font-bold uppercase text-neutral-400">Store:</div>
                                <div class="font-bold" x-text="invoice.store_name"></div>
                                <div class="text-neutral-600">Dhaka, Bangladesh</div>
                            </div>
                            <div x-show="invoice.show_payment" class="font-semibold mt-0.5">Payment: COD</div>
                        </div>
                    </div>

                    <!-- Sample Items Table -->
                    <table class="w-full text-left border-collapse text-[9.5px] mb-2">
                        <thead>
                            <tr class="bg-neutral-100/80 text-[8px] uppercase"
                                :style="{ borderBottom: '1.5px solid ' + invoice.accent_color, color: invoice.accent_color }">
                                <th class="py-1 px-1.5">Item</th>
                                <th class="py-1 px-1.5 text-center">Qty</th>
                                <th class="py-1 px-1.5 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="border-b border-neutral-200">
                                <td class="py-1.5 px-1.5 font-semibold">Botanical Canvas Tote (Black)</td>
                                <td class="py-1.5 px-1.5 text-center">1</td>
                                <td class="py-1.5 px-1.5 text-right font-bold">৳ 850</td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="text-right text-[10px] space-y-0.5">
                        <div class="text-neutral-600">Delivery: ৳ 80</div>
                        <div class="font-extrabold pt-1 inline-block px-1"
                             :style="{ borderTop: '1.5px solid ' + invoice.accent_color, color: invoice.accent_color }">
                            Total: ৳ 930
                        </div>
                    </div>

                    <div x-show="invoice.show_footer" class="mt-3 pt-2 border-t border-dashed border-neutral-300 text-center text-[8.5px] text-neutral-500" x-text="invoice.footer_note"></div>
                </div>

                <!-- Invoice Theme Presets -->
                <div class="space-y-1.5">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-neutral-500">Theme Presets (১ ক্লিকে থিম)</span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 text-[11px]">
                        <button type="button" @click="applyInvoicePreset('classic')" class="px-2 py-1.5 bg-white border border-neutral-300 hover:border-black rounded-xs font-semibold cursor-pointer">Classic Black</button>
                        <button type="button" @click="applyInvoicePreset('luxury')" class="px-2 py-1.5 bg-[#faf8f5] border border-[#c9a66b] text-[#7c5c28] rounded-xs font-semibold cursor-pointer">Champagne Gold</button>
                        <button type="button" @click="applyInvoicePreset('emerald')" class="px-2 py-1.5 bg-emerald-50 border border-emerald-400 text-emerald-900 rounded-xs font-semibold cursor-pointer">Boutique Green</button>
                        <button type="button" @click="applyInvoicePreset('navy')" class="px-2 py-1.5 bg-slate-50 border border-slate-400 text-slate-900 rounded-xs font-semibold cursor-pointer">Royal Navy</button>
                    </div>
                </div>
            </div>

            <!-- Right: Invoice Controls -->
            <div class="lg:col-span-7 p-6 space-y-4 text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-bold text-neutral-700 mb-1">Heading Text</label>
                        <input type="text" x-model="invoice.title_text" maxlength="40" class="w-full px-3 py-2 border border-neutral-300 rounded-md">
                    </div>
                    <div>
                        <label class="block font-bold text-neutral-700 mb-1">Store Display Name</label>
                        <input type="text" x-model="invoice.store_name" maxlength="80" class="w-full px-3 py-2 border border-neutral-300 rounded-md">
                    </div>
                    <div>
                        <label class="block font-bold text-neutral-700 mb-1">Font Family</label>
                        <select x-model="invoice.font_family" class="w-full px-3 py-2 border border-neutral-300 rounded-md bg-white">
                            <option value="sans">Clean Sans (Inter)</option>
                            <option value="serif">Luxury Editorial (Serif)</option>
                            <option value="modern">Jost Brand Geometric</option>
                            <option value="mono">Monospace Receipt</option>
                            <option value="condensed">Compact Condensed</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-neutral-700 mb-1">Tagline Under Logo</label>
                        <input type="text" x-model="invoice.tagline" maxlength="120" class="w-full px-3 py-2 border border-neutral-300 rounded-md">
                    </div>
                    <div>
                        <label class="block font-bold text-neutral-700 mb-1">Footer / Policy Note</label>
                        <input type="text" x-model="invoice.footer_note" maxlength="260" class="w-full px-3 py-2 border border-neutral-300 rounded-md">
                    </div>
                </div>

                <!-- Colors & Border -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-3.5 bg-neutral-50 border border-neutral-200 rounded-md">
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-700 mb-1">Accent Color</label>
                        <div class="flex items-center gap-2">
                            <input type="color" x-model="invoice.accent_color" class="w-9 h-8 p-0.5 border border-neutral-300 rounded-xs cursor-pointer">
                            <span class="font-mono text-[11px]" x-text="invoice.accent_color"></span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-700 mb-1">Paper / BG</label>
                        <div class="flex items-center gap-2">
                            <input type="color" x-model="invoice.surface_bg" class="w-9 h-8 p-0.5 border border-neutral-300 rounded-xs cursor-pointer">
                            <span class="font-mono text-[11px]" x-text="invoice.surface_bg"></span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-700 mb-1">Text Color</label>
                        <div class="flex items-center gap-2">
                            <input type="color" x-model="invoice.text_color" class="w-9 h-8 p-0.5 border border-neutral-300 rounded-xs cursor-pointer">
                            <span class="font-mono text-[11px]" x-text="invoice.text_color"></span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-700 mb-1">Border</label>
                        <select x-model="invoice.border_style" class="w-full px-2 py-1.5 border border-neutral-300 rounded-xs bg-white">
                            <option value="solid">Solid</option>
                            <option value="dashed">Dashed</option>
                            <option value="none">None</option>
                        </select>
                    </div>
                </div>

                <!-- Sizes Sliders -->
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 p-3.5 bg-neutral-50 border border-neutral-200 rounded-md">
                    <div>
                        <label class="flex justify-between text-[11px] font-semibold mb-1"><span>Logo Size</span><span class="font-mono" x-text="invoice.logo_height + 'px'"></span></label>
                        <input type="range" min="24" max="80" step="2" x-model.number="invoice.logo_height" class="w-full accent-neutral-900">
                    </div>
                    <div>
                        <label class="flex justify-between text-[11px] font-semibold mb-1"><span>Title Size</span><span class="font-mono" x-text="invoice.title_size + 'px'"></span></label>
                        <input type="range" min="12" max="30" step="1" x-model.number="invoice.title_size" class="w-full accent-neutral-900">
                    </div>
                    <div>
                        <label class="flex justify-between text-[11px] font-semibold mb-1"><span>Body Font</span><span class="font-mono" x-text="invoice.body_size + 'px'"></span></label>
                        <input type="range" min="10" max="18" step="1" x-model.number="invoice.body_size" class="w-full accent-neutral-900">
                    </div>
                    <div>
                        <label class="flex justify-between text-[11px] font-semibold mb-1"><span>Padding</span><span class="font-mono" x-text="invoice.padding_px + 'px'"></span></label>
                        <input type="range" min="12" max="50" step="2" x-model.number="invoice.padding_px" class="w-full accent-neutral-900">
                    </div>
                    <div>
                        <label class="flex justify-between text-[11px] font-semibold mb-1"><span>Barcode H</span><span class="font-mono" x-text="invoice.barcode_height + 'px'"></span></label>
                        <input type="range" min="20" max="60" step="2" x-model.number="invoice.barcode_height" class="w-full accent-neutral-900">
                    </div>
                    <div>
                        <label class="flex justify-between text-[11px] font-semibold mb-1"><span>Barcode W</span><span class="font-mono" x-text="invoice.barcode_width + 'x'"></span></label>
                        <input type="range" min="0.9" max="2.2" step="0.05" x-model.number="invoice.barcode_width" class="w-full accent-neutral-900">
                    </div>
                </div>

                <!-- Visibility Toggles -->
                <div class="flex flex-wrap gap-x-5 gap-y-2 p-3 border border-neutral-200 rounded-md font-semibold text-[11px]">
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" x-model="invoice.show_logo"> Show Logo</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" x-model="invoice.show_tagline"> Show Tagline</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" x-model="invoice.show_barcode"> Invoice Barcode</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" x-model="invoice.show_store_info"> Store Info</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" x-model="invoice.show_payment"> Payment Method</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" x-model="invoice.show_notes"> Order Notes</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" x-model="invoice.show_footer"> Footer Note</label>
                </div>
            </div>
        </div>

        <!-- TAB B: COURIER PRINT LABEL DESIGN STUDIO -->
        <div x-show="activeTab === 'label'" x-cloak class="grid grid-cols-1 lg:grid-cols-12">
            <!-- Left: Live Visual Courier Label Preview -->
            <div class="lg:col-span-5 bg-neutral-100 p-5 border-b lg:border-b-0 lg:border-r border-neutral-200 flex flex-col justify-between gap-4">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Live Courier Packing Label</span>
                    <span class="px-2 py-0.5 bg-white border border-neutral-300 rounded-xs text-[10px] font-mono text-neutral-700" x-text="label.width_in + 'in • ' + label.font_family.toUpperCase()"></span>
                </div>

                <div class="bg-white mx-auto w-full max-w-[330px] shadow-lg transition-all flex flex-col"
                     :style="{
                         padding: label.padding_px + 'px',
                         gap: label.gap_px + 'px',
                         fontFamily: fontMap[label.font_family] || fontMap.sans,
                         border: label.border_style === 'none' ? '1px dotted #d4d4d8' : (label.border_style === 'double' ? '3px double ' + label.accent_color : (label.border_style === 'dashed' ? '1.5px dashed ' + label.accent_color : '1.5px solid ' + label.accent_color))
                     }">
                    <div class="flex items-center justify-between pb-1.5"
                         :style="{ borderBottom: '1.5px solid ' + label.accent_color }">
                        <div>
                            <template x-if="label.show_logo">
                                <img src="{{ asset('assets/images/logo.png') }}" alt="Logo" class="h-6 w-auto object-contain">
                            </template>
                            <template x-if="!label.show_logo">
                                <div class="font-extrabold text-[11px]">MOUTOSHI HANDBAG</div>
                            </template>
                            <div class="text-[8px] font-bold text-neutral-700 mt-0.5" x-text="(label.hotline_prefix || '') + ' 01721551970'"></div>
                        </div>
                        <div class="text-right">
                            <div class="font-mono font-black" :style="{ fontSize: label.header_size + 'px', color: label.accent_color }">#MH-F16281</div>
                            <div class="text-[8px] text-neutral-500">09 Dec 2026</div>
                        </div>
                    </div>

                    <div x-show="label.show_zone_pill || label.show_consignment" class="flex items-center justify-between text-[9px]">
                        <span x-show="label.show_zone_pill" class="px-1.5 py-0.5 text-white font-extrabold uppercase"
                              :style="{ background: label.accent_color }">INSIDE DHAKA</span>
                        <span x-show="label.show_consignment" class="px-1.5 py-0.5 font-mono font-bold"
                              :style="{ border: '1px solid ' + label.accent_color, color: label.accent_color }">PATHAO: DH0512</span>
                    </div>

                    <div class="p-2" :style="{ border: '1.5px solid ' + label.accent_color }">
                        <div class="text-[8px] font-extrabold uppercase text-neutral-500" x-text="label.ship_to_label"></div>
                        <div class="font-black" :style="{ fontSize: Math.max(10, label.customer_size - 1) + 'px' }">Johirul Islam Sobuj</div>
                        <div class="font-mono font-bold" :style="{ fontSize: Math.max(10, label.customer_size - 1) + 'px' }">📞 01721551970</div>
                        <div class="text-neutral-700" :style="{ fontSize: Math.max(8.5, label.body_size - 1) + 'px' }">Savar, Baipal, Dhaka</div>
                    </div>

                    <div x-show="label.show_items" :style="{ fontSize: Math.max(8.5, label.body_size - 1) + 'px' }">
                        <div class="flex justify-between font-bold pb-0.5 mb-0.5" :style="{ borderBottom: '1px solid ' + label.accent_color }">
                            <span>Item</span><span>Qty / Price</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Botanical Canvas Tote (Black)</span><span class="font-bold">1 × ৳750</span>
                        </div>
                    </div>

                    <div x-show="label.show_cod_box" class="px-2.5 py-1.5 flex items-center justify-between"
                         :style="{ background: label.cod_bg_color, color: label.cod_text_color }">
                        <div class="text-[8.5px] font-bold uppercase" x-text="label.cod_label"></div>
                        <div class="font-mono font-black text-sm">৳ 830</div>
                    </div>

                    <div x-show="label.show_barcode" class="border border-dashed border-neutral-400 p-1 text-center">
                        <div class="text-[7px] font-bold uppercase text-neutral-500 flex justify-between px-1">
                            <span>INVOICE BARCODE</span><span>SCAN FOR ID ONLY</span>
                        </div>
                        <div class="h-5 w-28 bg-[repeating-linear-gradient(90deg,#111_0_2px,#fff_2px_4px,#111_4px_5px,#fff_5px_8px)] mx-auto my-0.5"></div>
                        <div class="font-mono text-[9px] font-black tracking-widest">MH-F16281</div>
                    </div>

                    <div x-show="label.show_footer" class="pt-1 border-t border-dashed border-neutral-300 flex justify-between text-[8px] text-neutral-500">
                        <span>From: Moutoshi Handbag</span>
                        <span x-text="label.footer_note"></span>
                    </div>
                </div>

                <!-- Label Presets -->
                <div class="space-y-1.5">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-neutral-500">Courier Label Presets</span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 text-[11px]">
                        <button type="button" @click="applyLabelPreset('classic')" class="px-2 py-1.5 bg-white border border-neutral-400 rounded-xs font-semibold cursor-pointer">Thermal Black</button>
                        <button type="button" @click="applyLabelPreset('pathao')" class="px-2 py-1.5 bg-red-50 border border-red-400 text-red-900 rounded-xs font-semibold cursor-pointer">Pathao Red</button>
                        <button type="button" @click="applyLabelPreset('emerald')" class="px-2 py-1.5 bg-emerald-50 border border-emerald-400 text-emerald-900 rounded-xs font-semibold cursor-pointer">Emerald COD</button>
                        <button type="button" @click="applyLabelPreset('gold')" class="px-2 py-1.5 bg-[#faf8f5] border border-[#c9a66b] text-[#7c5c28] rounded-xs font-semibold cursor-pointer">Gold Luxury</button>
                    </div>
                </div>
            </div>

            <!-- Right: Label Controls -->
            <div class="lg:col-span-7 p-6 space-y-4 text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-bold text-neutral-700 mb-1">Ship To Title</label>
                        <input type="text" x-model="label.ship_to_label" maxlength="40" class="w-full px-3 py-2 border border-neutral-300 rounded-md">
                    </div>
                    <div>
                        <label class="block font-bold text-neutral-700 mb-1">COD Box Title</label>
                        <input type="text" x-model="label.cod_label" maxlength="40" class="w-full px-3 py-2 border border-neutral-300 rounded-md">
                    </div>
                    <div>
                        <label class="block font-bold text-neutral-700 mb-1">Font Select</label>
                        <select x-model="label.font_family" class="w-full px-3 py-2 border border-neutral-300 rounded-md bg-white">
                            <option value="sans">Clean Sans (Thermal Crisp)</option>
                            <option value="mono">Monospace</option>
                            <option value="modern">Jost Brand Style</option>
                            <option value="serif">Classic Serif</option>
                            <option value="condensed">Bold Condensed</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-neutral-700 mb-1">Hotline Prefix</label>
                        <input type="text" x-model="label.hotline_prefix" maxlength="30" class="w-full px-3 py-2 border border-neutral-300 rounded-md">
                    </div>
                    <div>
                        <label class="block font-bold text-neutral-700 mb-1">Footer Note</label>
                        <input type="text" x-model="label.footer_note" maxlength="80" class="w-full px-3 py-2 border border-neutral-300 rounded-md">
                    </div>
                </div>

                <!-- Colors & Border -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-3.5 bg-neutral-50 border border-neutral-200 rounded-md">
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-700 mb-1">Border / Zone Color</label>
                        <div class="flex items-center gap-2">
                            <input type="color" x-model="label.accent_color" class="w-9 h-8 p-0.5 border border-neutral-300 rounded-xs cursor-pointer">
                            <span class="font-mono text-[11px]" x-text="label.accent_color"></span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-700 mb-1">COD Box BG</label>
                        <div class="flex items-center gap-2">
                            <input type="color" x-model="label.cod_bg_color" class="w-9 h-8 p-0.5 border border-neutral-300 rounded-xs cursor-pointer">
                            <span class="font-mono text-[11px]" x-text="label.cod_bg_color"></span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-700 mb-1">COD Text</label>
                        <div class="flex items-center gap-2">
                            <input type="color" x-model="label.cod_text_color" class="w-9 h-8 p-0.5 border border-neutral-300 rounded-xs cursor-pointer">
                            <span class="font-mono text-[11px]" x-text="label.cod_text_color"></span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-700 mb-1">Outer Border</label>
                        <select x-model="label.border_style" class="w-full px-2 py-1.5 border border-neutral-300 rounded-xs bg-white">
                            <option value="solid">Solid</option>
                            <option value="dashed">Dashed</option>
                            <option value="double">Double Frame</option>
                            <option value="none">None</option>
                        </select>
                    </div>
                </div>

                <!-- Structure, Sizes & Barcode Sliders -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-3.5 bg-neutral-50 border border-neutral-200 rounded-md">
                    <div>
                        <label class="flex justify-between text-[11px] font-semibold mb-1"><span>Label Width</span><span class="font-mono" x-text="label.width_in + 'in'"></span></label>
                        <input type="range" min="2.8" max="5.0" step="0.1" x-model.number="label.width_in" class="w-full accent-neutral-900">
                    </div>
                    <div>
                        <label class="flex justify-between text-[11px] font-semibold mb-1"><span>Padding</span><span class="font-mono" x-text="label.padding_px + 'px'"></span></label>
                        <input type="range" min="4" max="20" step="1" x-model.number="label.padding_px" class="w-full accent-neutral-900">
                    </div>
                    <div>
                        <label class="flex justify-between text-[11px] font-semibold mb-1"><span>Spacing</span><span class="font-mono" x-text="label.gap_px + 'px'"></span></label>
                        <input type="range" min="3" max="15" step="1" x-model.number="label.gap_px" class="w-full accent-neutral-900">
                    </div>
                    <div>
                        <label class="flex justify-between text-[11px] font-semibold mb-1"><span>Order ID px</span><span class="font-mono" x-text="label.header_size + 'px'"></span></label>
                        <input type="range" min="11" max="20" step="1" x-model.number="label.header_size" class="w-full accent-neutral-900">
                    </div>
                    <div>
                        <label class="flex justify-between text-[11px] font-semibold mb-1"><span>Customer px</span><span class="font-mono" x-text="label.customer_size + 'px'"></span></label>
                        <input type="range" min="10" max="19" step="0.5" x-model.number="label.customer_size" class="w-full accent-neutral-900">
                    </div>
                    <div>
                        <label class="flex justify-between text-[11px] font-semibold mb-1"><span>Item Text</span><span class="font-mono" x-text="label.body_size + 'px'"></span></label>
                        <input type="range" min="8" max="15" step="1" x-model.number="label.body_size" class="w-full accent-neutral-900">
                    </div>
                    <div>
                        <label class="flex justify-between text-[11px] font-semibold mb-1"><span>Barcode H</span><span class="font-mono" x-text="label.barcode_height + 'px'"></span></label>
                        <input type="range" min="20" max="58" step="2" x-model.number="label.barcode_height" class="w-full accent-neutral-900">
                    </div>
                    <div>
                        <label class="flex justify-between text-[11px] font-semibold mb-1"><span>Barcode W</span><span class="font-mono" x-text="label.barcode_width + 'x'"></span></label>
                        <input type="range" min="0.9" max="2.2" step="0.05" x-model.number="label.barcode_width" class="w-full accent-neutral-900">
                    </div>
                </div>

                <!-- Visibility Checkboxes -->
                <div class="flex flex-wrap gap-x-5 gap-y-2 p-3 border border-neutral-200 rounded-md font-semibold text-[11px]">
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" x-model="label.show_logo"> Logo</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" x-model="label.show_zone_pill"> Zone Badge</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" x-model="label.show_consignment"> Consignment / COD</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" x-model="label.show_items"> Items Table</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" x-model="label.show_cod_box"> COD Collect Box</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" x-model="label.show_barcode"> Invoice Barcode</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" x-model="label.show_notes"> Notes</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" x-model="label.show_footer"> Footer</label>
                </div>
            </div>
        </div>

        <!-- Studio Save Bar -->
        <div class="px-6 py-4 bg-neutral-50 border-t border-neutral-200 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-3">
                <button type="button" @click="resetDefaults()" class="px-3.5 py-2 border border-neutral-300 bg-white hover:border-black rounded-md font-semibold text-neutral-700 cursor-pointer">
                    Reset Defaults
                </button>
                <a href="{{ route('admin.orders.index') }}" class="text-neutral-600 hover:text-black underline font-medium">
                    Go to Web Orders to Print ↗
                </a>
                <span x-show="designStatus" x-cloak class="font-semibold"
                      :class="designError ? 'text-red-600' : 'text-emerald-700'"
                      x-text="designStatus"></span>
            </div>

            <button type="button" @click="saveDesigns()" :disabled="savingDesign"
                    class="px-6 py-2.5 bg-neutral-900 hover:bg-black text-white font-bold uppercase tracking-wider rounded-md transition cursor-pointer">
                <span x-text="savingDesign ? 'Saving Designs...' : '💾 Save Invoice & Label Designs'"></span>
            </button>
        </div>
    </div>

    <!-- Script for Print Design Studio & Settings Live Tests -->
    <script>
        function printDesignStudio() {
            return {
                activeTab: 'invoice',
                savingDesign: false,
                designStatus: '',
                designError: false,
                invoice: @json($invoiceDesign),
                label: @json($labelDesign),
                fontMap: {
                    sans: "'Inter', 'Helvetica Neue', Arial, sans-serif",
                    serif: "'Georgia', 'Times New Roman', serif",
                    modern: "'Jost', 'Futura', sans-serif",
                    mono: "ui-monospace, SFMono-Regular, Menlo, monospace",
                    condensed: "'Arial Narrow', 'Helvetica Neue', sans-serif"
                },
                init() {
                    this.$watch('invoice', (val) => {
                        const el = document.getElementById('hidden_invoice_design_json');
                        if (el) el.value = JSON.stringify(val);
                    });
                    this.$watch('label', (val) => {
                        const el = document.getElementById('hidden_courier_label_design_json');
                        if (el) el.value = JSON.stringify(val);
                    });
                },
                applyInvoicePreset(name) {
                    if (name === 'classic') {
                        Object.assign(this.invoice, { theme: 'classic', accent_color: '#1c1c1c', surface_bg: '#ffffff', text_color: '#222222', font_family: 'sans', border_style: 'solid' });
                    } else if (name === 'luxury') {
                        Object.assign(this.invoice, { theme: 'luxury', accent_color: '#8f6c2e', surface_bg: '#faf8f5', text_color: '#292524', font_family: 'serif', border_style: 'solid' });
                    } else if (name === 'emerald') {
                        Object.assign(this.invoice, { theme: 'emerald', accent_color: '#065f46', surface_bg: '#ffffff', text_color: '#111827', font_family: 'modern', border_style: 'solid' });
                    } else if (name === 'navy') {
                        Object.assign(this.invoice, { theme: 'navy', accent_color: '#1e3a8a', surface_bg: '#ffffff', text_color: '#0f172a', font_family: 'sans', border_style: 'solid' });
                    }
                },
                applyLabelPreset(name) {
                    if (name === 'classic') {
                        Object.assign(this.label, { theme: 'classic', accent_color: '#111111', cod_bg_color: '#111111', cod_text_color: '#ffffff', border_style: 'solid', font_family: 'sans' });
                    } else if (name === 'pathao') {
                        Object.assign(this.label, { theme: 'pathao', accent_color: '#991b1b', cod_bg_color: '#991b1b', cod_text_color: '#ffffff', border_style: 'solid', font_family: 'sans' });
                    } else if (name === 'emerald') {
                        Object.assign(this.label, { theme: 'emerald', accent_color: '#065f46', cod_bg_color: '#065f46', cod_text_color: '#ffffff', border_style: 'dashed', font_family: 'modern' });
                    } else if (name === 'gold') {
                        Object.assign(this.label, { theme: 'gold', accent_color: '#7c5c28', cod_bg_color: '#1c1c1c', cod_text_color: '#e5c488', border_style: 'double', font_family: 'serif' });
                    }
                },
                resetDefaults() {
                    this.invoice = @json(\App\Services\PrintDesignService::defaultInvoiceDesign());
                    this.label = @json(\App\Services\PrintDesignService::defaultLabelDesign());
                    this.designError = false;
                    this.designStatus = 'Reset to defaults — click Save to apply.';
                },
                saveDesigns() {
                    this.savingDesign = true;
                    this.designStatus = '';
                    this.designError = false;

                    fetch('{{ route("admin.settings.print-design") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            invoice_design: this.invoice,
                            label_design: this.label
                        })
                    })
                    .then(r => r.json())
                    .then(data => {
                        this.savingDesign = false;
                        if (data.success) {
                            this.invoice = data.invoice_design;
                            this.label = data.label_design;
                            this.designStatus = '✓ ' + data.message;
                        } else {
                            this.designError = true;
                            this.designStatus = data.message || 'Could not save designs.';
                        }
                    })
                    .catch(err => {
                        this.savingDesign = false;
                        this.designError = true;
                        this.designStatus = 'Error: ' + err.message;
                    });
                }
            };
        }

        function toggleFieldVisibility(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.type = el.type === 'password' ? 'text' : 'password';
        }

        document.getElementById('btnTestPathao')?.addEventListener('click', function() {
            const btn = this;
            const statusText = document.getElementById('testPathaoStatus');
            const resultBox = document.getElementById('testPathaoResult');

            btn.disabled = true;
            btn.innerHTML = 'Testing Connection...';
            statusText.innerText = 'Connecting to Pathao API...';
            resultBox.classList.add('hidden');

            const payload = {
                _token: '{{ csrf_token() }}',
                pathao_environment: document.getElementById('pathao_env_select').value,
                pathao_store_id: document.getElementById('pathao_store_input').value,
                pathao_client_id: document.getElementById('pathao_client_id_input').value,
                pathao_client_secret: document.getElementById('pathao_client_secret_input').value,
                pathao_client_email: document.getElementById('pathao_email_input').value,
                pathao_client_password: document.getElementById('pathao_password_input').value,
            };

            fetch('{{ route("admin.settings.test-pathao") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg> Test Connection & Fetch Stores';
                resultBox.classList.remove('hidden');

                if (data.success) {
                    statusText.innerText = '✓ Success!';
                    resultBox.className = 'mt-3 p-3 text-xs rounded-xs border bg-green-50 border-green-200 text-green-800';
                    let html = `<p class="font-bold">${data.message}</p>`;
                    if (data.stores && data.stores.length > 0) {
                        html += `<div class="mt-2"><span class="font-bold block">Available Stores:</span><ul class="list-disc list-inside mt-1 space-y-1">`;
                        data.stores.forEach(store => {
                            html += `<li><strong>ID ${store.store_id}</strong>: ${store.store_name} (${store.store_address || 'No address'}) <button type="button" class="ml-2 text-[10px] underline text-blue-700" onclick="document.getElementById('pathao_store_input').value = '${store.store_id}';">Use this Store ID</button></li>`;
                        });
                        html += `</ul></div>`;
                    }
                    resultBox.innerHTML = html;
                } else {
                    statusText.innerText = '✕ Connection Failed';
                    resultBox.className = 'mt-3 p-3 text-xs rounded-xs border bg-red-50 border-red-200 text-red-800';
                    resultBox.innerHTML = `<p class="font-bold">Error:</p><p>${data.message}</p>`;
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = 'Test Connection & Fetch Stores';
                statusText.innerText = '✕ Network Error';
                resultBox.classList.remove('hidden');
                resultBox.className = 'mt-3 p-3 text-xs rounded-xs border bg-red-50 border-red-200 text-red-800';
                resultBox.innerText = 'Network error or invalid server response: ' + err.message;
            });
        });

        // Script for Gemini Live Test Connection
        document.getElementById('btnTestGemini')?.addEventListener('click', function() {
            const btn = this;
            const statusText = document.getElementById('testGeminiStatus');
            const resultBox = document.getElementById('testGeminiResult');

            btn.disabled = true;
            btn.innerHTML = 'Testing Gemini AI...';
            statusText.innerText = 'Connecting to Google Gemini API...';
            resultBox.classList.add('hidden');

            const payload = {
                _token: '{{ csrf_token() }}',
                gemini_api_key: document.getElementById('gemini_api_key_input').value,
            };

            fetch('{{ route("admin.settings.test-gemini") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<svg class="w-3.5 h-3.5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg> Test Gemini AI Connection';
                resultBox.classList.remove('hidden');

                if (data.success) {
                    statusText.innerText = '✓ Connected!';
                    resultBox.className = 'mt-3 p-3 text-xs rounded-xs border bg-green-50 border-green-200 text-green-800 font-semibold';
                    resultBox.innerHTML = `✓ ${data.message} <br><span class="text-[11px] text-green-700">Ready to automatically import products from Pinterest, Shopify, Daraz and any online link.</span>`;
                } else {
                    statusText.innerText = '✕ Connection Failed';
                    resultBox.className = 'mt-3 p-3 text-xs rounded-xs border bg-red-50 border-red-200 text-red-800';
                    resultBox.innerHTML = `<p class="font-bold">Error:</p><p>${data.message}</p>`;
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = 'Test Gemini AI Connection';
                statusText.innerText = '✕ Network Error';
                resultBox.classList.remove('hidden');
                resultBox.className = 'mt-3 p-3 text-xs rounded-xs border bg-red-50 border-red-200 text-red-800';
                resultBox.innerText = 'Network error: ' + err.message;
            });
        });

        // Script for Sync Storage
        document.getElementById('btnSyncStorage')?.addEventListener('click', function() {
            const btn = this;
            const statusText = document.getElementById('syncStorageStatus');
            const resultBox = document.getElementById('syncStorageResult');

            btn.disabled = true;
            btn.innerHTML = 'Syncing Images...';
            statusText.innerText = 'Synchronizing storage files...';
            resultBox.classList.add('hidden');

            fetch('{{ route("admin.settings.sync-storage") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<svg class="w-3.5 h-3.5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg> Sync Images & Fix Storage Now';
                resultBox.classList.remove('hidden');

                if (data.success) {
                    statusText.innerText = '✓ Complete!';
                    resultBox.className = 'mt-3 p-3 text-xs rounded-xs border bg-green-50 border-green-200 text-green-800 font-semibold';
                    resultBox.innerHTML = `✓ ${data.message} (${data.copied || 0} files processed).`;
                } else {
                    statusText.innerText = '✕ Error';
                    resultBox.className = 'mt-3 p-3 text-xs rounded-xs border bg-red-50 border-red-200 text-red-800';
                    resultBox.innerHTML = `<p class="font-bold">Error:</p><p>${data.message}</p>`;
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = 'Sync Images & Fix Storage Now';
                statusText.innerText = '✕ Error';
                resultBox.classList.remove('hidden');
                resultBox.className = 'mt-3 p-3 text-xs rounded-xs border bg-red-50 border-red-200 text-red-800';
                resultBox.innerText = 'Sync failed: ' + err.message;
            });
        });

        // Facebook Test Connection
        document.getElementById('btnTestFacebook')?.addEventListener('click', function() {
            const btn = this;
            const statusEl = document.getElementById('fbSyncStatus');
            const resultEl = document.getElementById('fbSyncResult');
            btn.disabled = true;
            statusEl.innerText = 'Checking Facebook Graph API...';
            resultEl.classList.add('hidden');

            fetch('{{ route("admin.settings.test-facebook") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    fb_app_id: document.getElementById('fb_app_id_input').value,
                    fb_app_secret: document.getElementById('fb_app_secret_input').value,
                    fb_page_id: document.getElementById('fb_page_id_input').value,
                    fb_page_access_token: document.getElementById('fb_page_token_input').value,
                })
            })
            .then(r => r.json())
            .then(data => {
                btn.disabled = false;
                resultEl.classList.remove('hidden');
                statusEl.innerText = data.success ? '✓ Connected' : '✕ Failed';
                resultEl.className = 'p-3 text-xs rounded-xs border ' + (data.success ? 'bg-green-50 border-green-200 text-green-800 font-semibold' : 'bg-red-50 border-red-200 text-red-800');
                resultEl.innerText = data.message;
            })
            .catch(err => {
                btn.disabled = false;
                statusEl.innerText = '✕ Error';
                resultEl.classList.remove('hidden');
                resultEl.className = 'p-3 text-xs rounded-xs border bg-red-50 border-red-200 text-red-800';
                resultEl.innerText = err.message;
            });
        });

        // Facebook Sync Now
        document.getElementById('btnSyncFacebookNow')?.addEventListener('click', function() {
            const btn = this;
            const statusEl = document.getElementById('fbSyncStatus');
            const resultEl = document.getElementById('fbSyncResult');
            btn.disabled = true;
            btn.innerText = 'Syncing Posts & High-Res Photos...';
            statusEl.innerText = 'Fetching posts from Facebook & analyzing with Gemini AI...';
            resultEl.classList.add('hidden');

            fetch('{{ route("admin.products.facebook-sync") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    limit: 10,
                    fb_filter_mode: document.getElementById('fb_filter_mode_select')?.value,
                    fb_default_status: document.getElementById('fb_default_status_select')?.value,
                })
            })
            .then(r => r.json())
            .then(data => {
                btn.disabled = false;
                btn.innerText = '📘 Sync New Posts Now';
                resultEl.classList.remove('hidden');
                statusEl.innerText = data.success ? '✓ Done' : '✕ Error';
                resultEl.className = 'p-3 text-xs rounded-xs border ' + (data.success ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800');
                let html = `<p class="font-bold">${data.message}</p>`;
                if (data.details && data.details.length > 0) {
                    html += '<ul class="mt-2 list-disc list-inside space-y-0.5 text-[11px]">';
                    data.details.forEach(item => {
                        html += `<li><strong>[${item.status.toUpperCase()}]</strong> ${item.title || item.fb_post_id} — ${item.message}</li>`;
                    });
                    html += '</ul>';
                }
                resultEl.innerHTML = html;
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerText = '📘 Sync New Posts Now';
                statusEl.innerText = '✕ Error';
                resultEl.classList.remove('hidden');
                resultEl.className = 'p-3 text-xs rounded-xs border bg-red-50 border-red-200 text-red-800';
                resultEl.innerText = err.message;
            });
        });

        // Exchange User Token for Never-Expiring Page Token
        document.getElementById('btnExchangeFbToken')?.addEventListener('click', function() {
            const userToken = document.getElementById('fb_short_user_token_input').value.trim();
            if (!userToken) {
                alert('Please paste a User Access Token first.');
                return;
            }
            const btn = this;
            const statusEl = document.getElementById('fbSyncStatus');
            const resultEl = document.getElementById('fbSyncResult');
            btn.disabled = true;
            statusEl.innerText = 'Exchanging token...';

            fetch('{{ route("admin.settings.exchange-facebook-token") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    user_token: userToken,
                    fb_app_id: document.getElementById('fb_app_id_input').value,
                    fb_app_secret: document.getElementById('fb_app_secret_input').value,
                    fb_page_id: document.getElementById('fb_page_id_input').value,
                })
            })
            .then(r => r.json())
            .then(data => {
                btn.disabled = false;
                resultEl.classList.remove('hidden');
                if (data.success) {
                    document.getElementById('fb_page_id_input').value = data.page_id;
                    document.getElementById('fb_page_token_input').value = data.page_access_token;
                    statusEl.innerText = '✓ Permanent Token Saved!';
                    resultEl.className = 'p-3 text-xs rounded-xs border bg-green-50 border-green-200 text-green-800 font-semibold';
                    resultEl.innerText = data.message;
                } else {
                    statusEl.innerText = '✕ Exchange Failed';
                    resultEl.className = 'p-3 text-xs rounded-xs border bg-red-50 border-red-200 text-red-800';
                    resultEl.innerText = data.message;
                }
            })
            .catch(err => {
                btn.disabled = false;
                statusEl.innerText = '✕ Error';
            });
        });

        // Test Fraud Checker API
        document.getElementById('btnTestFraudChecker')?.addEventListener('click', function() {
            const btn = this;
            const statusEl = document.getElementById('testFraudStatus');
            const resultEl = document.getElementById('testFraudResult');
            btn.disabled = true;
            statusEl.innerText = 'Running fraud check...';
            resultEl.classList.add('hidden');

            fetch('{{ route("admin.settings.test-fraud-checker") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    bdcourier_api_key: document.getElementById('bdcourier_api_key_input')?.value,
                    fraudbd_api_key: document.getElementById('fraudbd_api_key_input')?.value,
                    steadfast_api_key: document.getElementById('steadfast_api_key_input')?.value,
                    steadfast_secret_key: document.getElementById('steadfast_secret_key_input')?.value,
                    pathao_client_email: document.getElementById('pathao_email_input')?.value,
                    pathao_client_password: document.getElementById('pathao_password_input')?.value,
                    pathao_fraud_check_enabled: document.getElementById('pathao_fraud_enabled_input')?.checked ? 1 : 0,
                    phone: document.getElementById('fraud_test_phone_input').value,
                })
            })
            .then(r => r.json())
            .then(data => {
                btn.disabled = false;
                resultEl.classList.remove('hidden');
                statusEl.innerText = data.success ? ('✓ ' + data.risk_label) : '✕ Failed';
                resultEl.className = 'p-3 text-xs rounded-xs border ' + (data.success ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800');
                let couriersHtml = '';
                if (data.courier_api?.couriers?.length) {
                    couriersHtml = '<div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-1.5">' + data.courier_api.couriers.map(c =>
                        `<div class="px-2.5 py-1.5 bg-white border border-neutral-200 rounded-xs flex items-center justify-between">
                            <strong>${c.name}</strong>
                            <span class="font-mono">${c.delivered}✓ / ${c.cancelled}✕ (${c.ratio}%)</span>
                        </div>`
                    ).join('') + '</div>';
                }
                const extMsg = data.courier_api?.message ? `<br><span class="text-[11px]">${data.courier_api.message}</span>` : '';
                resultEl.innerHTML = `<strong>${data.phone}: ${data.risk_label}</strong> — ${data.message}${extMsg}${couriersHtml}`;
            })
            .catch(err => {
                btn.disabled = false;
                statusEl.innerText = '✕ Error';
                resultEl.classList.remove('hidden');
                resultEl.className = 'p-3 text-xs rounded-xs border bg-red-50 border-red-200 text-red-800';
                resultEl.innerText = err.message;
            });
        });

        // Test Gmail SMTP OTP Delivery
        document.getElementById('btnTestMail')?.addEventListener('click', function() {
            const btn = this;
            const statusEl = document.getElementById('testMailStatus');
            const resultEl = document.getElementById('testMailResult');
            const testTo = document.getElementById('test_mail_to_input').value.trim();
            if (!testTo) {
                alert('Please enter a recipient Gmail address to test.');
                return;
            }
            btn.disabled = true;
            statusEl.innerText = 'Sending test OTP email...';
            resultEl.classList.add('hidden');

            const mailUser = document.getElementById('mail_username_input').value.trim();
            document.getElementById('mail_from_address_input').value = mailUser;

            fetch('{{ route("admin.settings.test-mail") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    test_email: testTo,
                    mail_provider: document.getElementById('mail_provider_input').value,
                    brevo_api_key: document.getElementById('brevo_api_key_input').value.trim(),
                    mail_host: document.getElementById('mail_host_input').value.trim(),
                    mail_port: document.getElementById('mail_port_input').value.trim(),
                    mail_encryption: document.getElementById('mail_encryption_input').value,
                    mail_username: mailUser,
                    mail_password: document.getElementById('mail_password_input').value.trim(),
                    mail_from_address: mailUser,
                    mail_from_name: document.getElementById('mail_from_name_input').value.trim(),
                })
            })
            .then(r => r.json())
            .then(data => {
                btn.disabled = false;
                resultEl.classList.remove('hidden');
                statusEl.innerText = data.success ? '✓ Email Sent!' : '✕ Failed';
                resultEl.className = 'p-3 text-xs rounded-xs border ' + (data.success ? 'bg-green-50 border-green-200 text-green-800 font-semibold' : 'bg-red-50 border-red-200 text-red-800');
                resultEl.innerText = data.message;
            })
            .catch(err => {
                btn.disabled = false;
                statusEl.innerText = '✕ Error';
                resultEl.classList.remove('hidden');
                resultEl.className = 'p-3 text-xs rounded-xs border bg-red-50 border-red-200 text-red-800';
                resultEl.innerText = err.message;
            });
        });

        // Test WhatsApp Order Notification
        document.getElementById('btnTestWhatsApp')?.addEventListener('click', function() {
            const btn = this;
            const statusEl = document.getElementById('testWaStatus');
            const resultEl = document.getElementById('testWaResult');
            const testPhone = document.getElementById('test_wa_phone_input').value.trim();
            if (!testPhone) {
                alert('Please enter a WhatsApp phone number (e.g. 017XXXXXXXX) to test.');
                return;
            }
            btn.disabled = true;
            statusEl.innerText = 'Sending test WhatsApp message...';
            resultEl.classList.add('hidden');

            fetch('{{ route("admin.settings.test-whatsapp") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    test_phone: testPhone,
                    whatsapp_provider: document.getElementById('whatsapp_provider_input').value,
                    whatsapp_phone_number_id: document.getElementById('wa_phone_id_input')?.value.trim(),
                    whatsapp_access_token: document.getElementById('wa_access_token_input')?.value.trim(),
                    whatsapp_template_name: document.getElementById('wa_template_name_input')?.value.trim(),
                    whatsapp_template_lang: document.getElementById('wa_template_lang_input')?.value.trim(),
                    whatsapp_instance_id: document.getElementById('wa_instance_id_input')?.value.trim(),
                    whatsapp_token: document.getElementById('wa_token_input')?.value.trim(),
                    whatsapp_webhook_url: document.getElementById('wa_webhook_url_input')?.value.trim(),
                    whatsapp_webhook_token: document.getElementById('wa_webhook_token_input')?.value.trim(),
                })
            })
            .then(r => r.json())
            .then(data => {
                btn.disabled = false;
                resultEl.classList.remove('hidden');
                statusEl.innerText = data.success ? '✓ WhatsApp Sent!' : '✕ Failed';
                resultEl.className = 'p-3 text-xs rounded-xs border ' + (data.success ? 'bg-green-50 border-green-200 text-green-800 font-semibold' : 'bg-red-50 border-red-200 text-red-800');
                resultEl.innerText = data.message;
            })
            .catch(err => {
                btn.disabled = false;
                statusEl.innerText = '✕ Error';
                resultEl.classList.remove('hidden');
                resultEl.className = 'p-3 text-xs rounded-xs border bg-red-50 border-red-200 text-red-800';
                resultEl.innerText = err.message;
            });
        });

        // Test SMS Order Notification
        document.getElementById('btnTestSms')?.addEventListener('click', function() {
            const btn = this;
            const statusEl = document.getElementById('testSmsStatus');
            const resultEl = document.getElementById('testSmsResult');
            const testPhone = document.getElementById('test_sms_phone_input').value.trim();
            if (!testPhone) {
                alert('Please enter a mobile number (e.g. 017XXXXXXXX) to send a test SMS.');
                return;
            }
            btn.disabled = true;
            statusEl.innerText = 'Sending test SMS...';
            resultEl.classList.add('hidden');

            fetch('{{ route("admin.settings.test-sms") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    test_phone: testPhone,
                    sms_provider: document.getElementById('sms_provider_input').value,
                    sms_api_key: document.getElementById('sms_api_key_input')?.value.trim(),
                    sms_device_id: document.getElementById('sms_device_id_input')?.value.trim(),
                    sms_sender_id: document.getElementById('sms_sender_id_input')?.value.trim(),
                    sms_webhook_url: document.getElementById('sms_webhook_url_input')?.value.trim(),
                })
            })
            .then(r => r.json())
            .then(data => {
                btn.disabled = false;
                resultEl.classList.remove('hidden');
                statusEl.innerText = data.success ? '✓ SMS Sent!' : '✕ Failed';
                resultEl.className = 'p-3 text-xs rounded-xs border ' + (data.success ? 'bg-green-50 border-green-200 text-green-800 font-semibold' : 'bg-red-50 border-red-200 text-red-800');
                resultEl.innerText = data.message;
            })
            .catch(err => {
                btn.disabled = false;
                statusEl.innerText = '✕ Error';
                resultEl.classList.remove('hidden');
                resultEl.className = 'p-3 text-xs rounded-xs border bg-red-50 border-red-200 text-red-800';
                resultEl.innerText = err.message;
            });
        });

        document.getElementById('btnTestMetaCapi')?.addEventListener('click', async function() {
            const btn = this;
            const statusEl = document.getElementById('testCapiStatus');
            const resultBox = document.getElementById('testCapiResult');
            const pixelId = document.getElementById('capi_pixel_id_input')?.value?.trim() || '';
            const token = document.getElementById('capi_token_input')?.value?.trim() || '';
            const testCode = document.getElementById('capi_test_code_input')?.value?.trim() || '';

            btn.disabled = true;
            btn.textContent = 'Sending Test Event...';
            statusEl.textContent = 'Contacting Meta Graph API...';
            resultBox.classList.add('hidden');

            try {
                const res = await fetch('{{ route("admin.settings.test-meta-capi") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        seo_fb_pixel_id: pixelId,
                        meta_capi_access_token: token,
                        meta_capi_test_event_code: testCode
                    })
                });
                const data = await res.json();
                resultBox.classList.remove('hidden');
                statusEl.textContent = data.success ? '✓ CAPI Event Received!' : '✕ Failed';
                resultBox.className = 'p-3 text-xs rounded-xs border ' + (data.success ? 'bg-emerald-50 border-emerald-300 text-emerald-800 font-semibold' : 'bg-red-50 border-red-300 text-red-700');
                resultBox.textContent = data.message || 'Done';
            } catch (e) {
                statusEl.textContent = '✕ Request error';
                resultBox.classList.remove('hidden');
                resultBox.className = 'p-3 text-xs rounded-xs border bg-red-50 border-red-300 text-red-700';
                resultBox.textContent = e.message;
            } finally {
                btn.disabled = false;
                btn.textContent = '⚡ Send Test CAPI Event';
            }
        });
    </script>

@endsection
