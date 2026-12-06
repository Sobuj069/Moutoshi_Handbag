@props(['product' => null])

@php
    $storePhoneRaw = (string) \App\Models\Setting::get('phone', '01721551970');
    $waDigits = preg_replace('/\D+/', '', $storePhoneRaw) ?? '';
    if (str_starts_with($waDigits, '01') && strlen($waDigits) === 11) {
        $waDigits = '88'.$waDigits;
    } elseif (str_starts_with($waDigits, '1') && strlen($waDigits) === 10) {
        $waDigits = '880'.$waDigits;
    }

    $isProductContext = $product instanceof \App\Models\Product;
    if ($isProductContext) {
        $productUrl = route('product.show', $product->slug);
        $productPrice = number_format((float) $product->price, 0);
        $waMessage = "Assalamu Alaikum! আমি এই ব্যাগটি নিয়ে জানতে চাই:\n"
            ."👜 {$product->title} (৳{$productPrice})\n"
            ."🔗 {$productUrl}";
    } else {
        $waMessage = 'Assalamu Alaikum! আমি Moutoshi Handbag-এর ব্যাগগুলো নিয়ে জানতে চাই।';
    }

    $waUrl = $waDigits !== '' ? 'https://wa.me/'.$waDigits.'?text='.rawurlencode($waMessage) : null;

    $messengerUrl = trim((string) \App\Models\Setting::get('messenger_url', ''));
    if ($messengerUrl === '') {
        $fbUrl = trim((string) \App\Models\Setting::get('facebook_url', ''));
        if ($fbUrl !== '' && preg_match('#facebook\.com/([^/?\#]+)#i', $fbUrl, $m)) {
            $handle = trim($m[1]);
            if ($handle !== '' && ! in_array(strtolower($handle), ['profile.php', 'pages', 'share', 'sharer'], true)) {
                $messengerUrl = 'https://m.me/'.$handle;
            }
        }
    }
@endphp

@if($waUrl || $messengerUrl)
    <div x-data="{ open: false }"
         class="fixed bottom-5 right-4 sm:right-6 z-40 flex flex-col items-end gap-2.5 print:hidden">

        @if($messengerUrl)
            <a href="{{ $messengerUrl }}"
               target="_blank"
               rel="noopener noreferrer"
               aria-label="Chat on Facebook Messenger"
               title="Messenger Chat"
               class="group flex items-center gap-2">
                <span class="hidden sm:inline-block opacity-0 group-hover:opacity-100 transition bg-[#1c1c1c] text-white text-[11px] font-semibold px-3 py-1.5 rounded-full shadow-md whitespace-nowrap">
                    Messenger Inbox
                </span>
                <span class="w-11 h-11 rounded-full text-white flex items-center justify-center shadow-lg hover:scale-110 transition-transform"
                      style="background: linear-gradient(135deg, #00B2FF 0%, #006AFF 55%, #A033FF 100%);">
                    <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 2C6.36 2 2 6.13 2 11.7c0 2.91 1.19 5.44 3.14 7.17.16.14.26.35.27.57l.05 1.78c.02.57.61.94 1.13.71l1.98-.87c.17-.08.36-.1.55-.05.91.25 1.87.39 2.88.39 5.64 0 10-4.13 10-9.7C22 6.13 17.64 2 12 2zm5.99 7.46-2.94 4.66c-.47.74-1.47.92-2.17.39l-2.34-1.75a.6.6 0 0 0-.72 0l-3.16 2.4c-.42.32-.97-.18-.69-.63l2.94-4.66c.47-.74 1.47-.92 2.17-.39l2.34 1.75c.21.16.51.16.72 0l3.16-2.4c.42-.32.97.18.69.63z"/>
                    </svg>
                </span>
            </a>
        @endif

        @if($waUrl)
            <a href="{{ $waUrl }}"
               target="_blank"
               rel="noopener noreferrer"
               aria-label="{{ $isProductContext ? 'Ask about ' . $product->title . ' on WhatsApp' : 'Chat with Moutoshi Handbag on WhatsApp' }}"
               title="WhatsApp Chat"
               class="group flex items-center gap-2.5">
                <span class="hidden sm:inline-flex items-center gap-1.5 bg-white border border-emerald-200 text-neutral-900 text-xs font-bold px-3.5 py-2 rounded-full shadow-lg group-hover:bg-emerald-50 transition whitespace-nowrap">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>{{ $isProductContext ? 'এই ব্যাগ নিয়ে WhatsApp করুন' : 'WhatsApp-এ কথা বলুন' }}</span>
                </span>
                <span class="w-13 h-13 rounded-full bg-[#25D366] hover:bg-[#20bd5a] text-white flex items-center justify-center shadow-xl hover:scale-110 transition-transform ring-4 ring-[#25D366]/20">
                    <svg class="w-7 h-7 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12.031 2C6.498 2 2 6.498 2 12.031c0 1.766.462 3.49 1.337 5.012L2 22l5.086-1.333a9.978 9.978 0 0 0 4.945 1.307h.004c5.532 0 10.03-4.498 10.03-10.031C22.065 6.498 17.563 2 12.031 2zm5.847 14.236c-.246.693-1.44 1.326-1.99 1.404-.508.073-1.152.104-1.858-.118-.428-.136-.978-.317-1.685-.622-2.967-1.281-4.904-4.277-5.052-4.474-.148-.197-1.206-1.605-1.206-3.061s.764-2.172 1.034-2.468c.271-.296.591-.37.788-.37.197 0 .394.002.567.01.182.009.427-.069.668.51.246.591.838 2.047.912 2.195.074.148.123.32.025.518-.099.197-.148.32-.296.493-.148.172-.311.385-.444.518-.148.148-.302.309-.13.605.172.296.768 1.267 1.649 2.053 1.134 1.012 2.091 1.326 2.387 1.474.296.148.468.123.641-.074.172-.197.739-.863.937-1.158.197-.296.394-.246.666-.148.271.099 1.726.814 2.022.962.296.148.493.222.567.345.074.123.074.715-.172 1.408z"/>
                    </svg>
                </span>
            </a>
        @endif
    </div>
@endif
