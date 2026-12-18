@extends('layouts.app')

@section('content')

    <!-- Breadcrumb -->
    <nav aria-label="Breadcrumb" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 text-xs font-medium tracking-wider uppercase text-neutral-500">
        <a href="{{ route('home') }}" class="hover:text-black">Home</a>
        <span class="mx-2">/</span>
        @if($product->category)
            <a href="{{ route('shop.index', $product->category->slug) }}" class="hover:text-black">{{ $product->category->name }}</a>
            <span class="mx-2">/</span>
        @endif
        <span class="text-neutral-900 truncate">{{ $product->title }}</span>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 lg:py-10">
        @if($product->supports_customization)
            <div class="mb-10">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-5">
                    <div>
                        <span class="text-[11px] font-bold tracking-[0.22em] uppercase text-[#85622a] block mb-1">
                            ✦ PERSONALIZE THIS HOODIE
                        </span>
                        <h1 class="text-2xl sm:text-3xl font-extrabold uppercase tracking-wide text-neutral-900 font-sans leading-tight">
                            {{ $product->title }}
                        </h1>
                        @if($product->short_description)
                            <p class="text-xs sm:text-sm text-neutral-600 font-light mt-1 max-w-3xl">{{ $product->short_description }}</p>
                        @endif
                    </div>
                    <a href="{{ route('hoodies.studio') }}" class="text-xs font-bold uppercase tracking-wider text-neutral-700 hover:text-black underline shrink-0">
                        Compare All Hoodie Styles →
                    </a>
                </div>

                <x-hoodie-customizer :single-product="$product" instance-id="product_studio" />

                <!-- Product Details & Description Accordion -->
                <div class="mt-8 bg-white border border-neutral-200 p-6 grid grid-cols-1 md:grid-cols-2 gap-6 text-xs text-neutral-700 leading-relaxed">
                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-neutral-900 mb-2">Product Details &amp; Fabric Specs</h2>
                        <div class="prose prose-sm max-w-none">{!! $product->description ?? $product->short_description !!}</div>
                    </div>
                    <div class="space-y-2 border-t md:border-t-0 md:border-l border-neutral-200 pt-4 md:pt-0 md:pl-6">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-neutral-900 mb-2">Shipping, Print &amp; Delivery</h2>
                        <p>• Custom print turnaround: Printed fresh within 24 hours in Dhaka.</p>
                        <p>• Inside Dhaka: ৳ 80 (24–48 hrs) | Outside Dhaka: ৳ 130 (48–72 hrs).</p>
                        <p>• Cash on Delivery available nationwide — inspect parcel upon delivery.</p>
                    </div>
                </div>
            </div>
        @else
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-16" 
             x-data="{
                 activeImage: '{{ $product->primary_image_url }}',
                 selectedVariant: '{{ $product->variants->first()?->name ?? 'Default' }}',
                 quantity: 1,
                 activeTab: 'desc'
             }">
            
            @php
                $allImages = collect();
                if ($product->primary_image_url) {
                    $allImages->push((object)[
                        'url' => $product->primary_image_url,
                        'is_primary' => true
                    ]);
                }
                foreach ($product->images as $img) {
                    if ($img->url !== $product->primary_image_url) {
                        $allImages->push((object)[
                            'url' => $img->url,
                            'is_primary' => false
                        ]);
                    }
                }
            @endphp

            <!-- Left: Gallery -->
            <div class="flex flex-col-reverse md:flex-row gap-4">
                <!-- Thumbnails -->
                @if($allImages->count() > 1)
                    <div class="flex md:flex-col gap-3 overflow-x-auto md:overflow-y-auto max-h-[550px] shrink-0 pb-2 md:pb-0 scrollbar-thin">
                        @foreach($allImages as $item)
                            <button type="button" 
                                    @click="activeImage = '{{ $item->url }}'"
                                    class="w-16 h-20 sm:w-20 sm:h-24 shrink-0 border-2 overflow-hidden transition cursor-pointer bg-neutral-100 rounded-xs"
                                    :class="activeImage === '{{ $item->url }}' ? 'border-[#1c1c1c] ring-1 ring-[#1c1c1c]' : 'border-neutral-200 hover:border-neutral-400 opacity-75 hover:opacity-100'">
                                <img src="{{ $item->url }}" alt="{{ $product->title }}" 
                                     onerror="this.onerror=null; this.src='{{ asset('assets/images/logo.png') }}';"
                                     class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif

                <!-- Main Active Image -->
                <div class="flex-1 bg-[#f9f9f9] border border-neutral-200 overflow-hidden relative aspect-[4/5] max-h-[620px]">
                    @if($product->is_sale && $product->discount_percent > 0)
                        <span class="absolute top-4 left-4 z-10 bg-[#c9a66b] text-white text-xs font-bold uppercase tracking-wider px-3 py-1 shadow-sm">
                            SAVE {{ $product->discount_percent }}%
                        </span>
                    @endif
                    <img :src="activeImage" 
                         alt="{{ $product->title }}" 
                         class="w-full h-full object-cover object-center transition duration-500 hover:scale-105 cursor-zoom-in">
                </div>
            </div>

            <!-- Right: Product Info & Buy Controls -->
            <div class="flex flex-col justify-start space-y-6">
                <div>
                    @if($product->category)
                        <span class="text-xs font-bold tracking-[0.2em] uppercase text-[#c9a66b] block mb-1">
                            {{ $product->category->name }}
                        </span>
                    @endif
                    <h1 class="text-2xl sm:text-3xl font-extrabold uppercase tracking-wide text-neutral-900 font-sans leading-tight">
                        {{ $product->title }}
                    </h1>
                    <div class="mt-2 flex items-center gap-2 text-xs text-neutral-500 font-medium">
                        <span>SKU: {{ $product->sku ?? 'PTC-8821' }}</span>
                        <span>•</span>
                        <a href="#reviews" class="flex items-center text-[#c9a66b] hover:underline">
                            @if($reviewCount > 0)
                                @for($i = 1; $i <= 5; $i++)
                                    <span>{{ $i <= round($avgRating) ? '★' : '☆' }}</span>
                                @endfor
                                <span class="ml-1 text-neutral-700 font-bold">({{ number_format($avgRating, 1) }} / 5.0 • {{ $reviewCount }} {{ \Illuminate\Support\Str::plural('review', $reviewCount) }})</span>
                            @else
                                <span>☆☆☆☆☆</span>
                                <span class="ml-1 text-neutral-600 font-semibold">Be the first to review</span>
                            @endif
                        </a>
                    </div>
                </div>

                <!-- Pricing -->
                <div class="flex items-baseline gap-3 pb-4 border-b border-neutral-200">
                    <span class="text-2xl sm:text-3xl font-extrabold text-[#1c1c1c]">
                        {{ $product->formatted_price }}
                    </span>
                    @if($product->compare_at_price && $product->compare_at_price > $product->price)
                        <span class="text-lg text-neutral-400 line-through">
                            {{ $product->formatted_compare_price }}
                        </span>
                        <span class="text-xs font-bold text-red-600 bg-red-50 px-2 py-0.5 rounded-sm">
                            {{ $product->discount_percent }}% OFF
                        </span>
                    @endif
                </div>

                <!-- Short Description -->
                @if($product->short_description)
                    <p class="text-xs sm:text-sm text-neutral-600 font-light leading-relaxed">
                        {{ $product->short_description }}
                    </p>
                @endif

                <!-- Variant Selection -->
                @if($product->variants->count() > 0)
                    <div class="space-y-3">
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-900">
                            COLOR: <span class="font-normal text-neutral-600" x-text="selectedVariant"></span>
                        </label>
                        <div class="flex flex-wrap gap-2.5">
                            @foreach($product->variants as $variant)
                                <button type="button"
                                        @click="selectedVariant = '{{ $variant->name }}'"
                                        class="px-4 py-2 text-xs font-semibold uppercase tracking-wider border transition flex items-center gap-2"
                                        :class="selectedVariant === '{{ $variant->name }}' ? 'border-black bg-neutral-900 text-white' : 'border-neutral-300 text-neutral-800 hover:border-black'">
                                    @if($variant->color_code)
                                        <span class="w-2.5 h-2.5 rounded-full border border-neutral-400" style="background-color: {{ $variant->color_code }}"></span>
                                    @endif
                                    <span>{{ $variant->name }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Quantity & Actions -->
                <div class="space-y-4 pt-2">
                    <div class="flex items-center gap-4">
                        <label class="text-xs font-bold uppercase tracking-wider text-neutral-900">QUANTITY:</label>
                        <div class="flex items-center border border-neutral-300 w-32">
                            <button type="button" @click="if (quantity > 1) quantity--" class="px-3 py-2 text-sm hover:bg-neutral-100 transition">-</button>
                            <input type="number" x-model="quantity" readonly class="w-full text-center text-xs font-bold py-2 border-none focus:outline-none">
                            <button type="button" @click="quantity++" class="px-3 py-2 text-sm hover:bg-neutral-100 transition">+</button>
                        </div>
                    </div>

                    <!-- Dual CTAs -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                        <!-- Add to Cart (Opens Slide Drawer) -->
                        <button type="button"
                                @click="$store.cart.addToCart({{ $product->id }}, quantity, selectedVariant)"
                                class="w-full border-2 border-[#1c1c1c] text-[#1c1c1c] py-4 px-6 text-xs font-bold tracking-[0.2em] uppercase hover:bg-neutral-100 transition text-center shadow-xs cursor-pointer">
                            ADD TO BAG
                        </button>

                        <!-- Buy It Now / 1-Click Direct to Checkout -->
                        <button type="button"
                                @click="buyNowToCheckout({{ $product->id }}, quantity, selectedVariant)"
                                class="w-full bg-[#1c1c1c] text-white py-4 px-6 text-xs font-bold tracking-[0.2em] uppercase hover:bg-neutral-800 transition text-center shadow-md cursor-pointer">
                            BUY IT NOW (ক্যাশ অন ডেলিভারি)
                        </button>
                    </div>
                </div>

                <!-- Trust Points -->
                <div class="border-t border-neutral-200 pt-6 space-y-2.5 text-xs text-neutral-600">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Cash on Delivery available all over Bangladesh</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Delivery: 24-48 hours (Dhaka) | 48-72 hours (Outside Dhaka)</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>7 Days hassle-free exchange & replacement guarantee</span>
                    </div>
                </div>

                <!-- Accordion Tabs -->
                <div class="border-t border-neutral-200 pt-6">
                    <div class="border-b border-neutral-200 pb-3">
                        <button type="button" 
                                @click="activeTab = (activeTab === 'desc' ? '' : 'desc')"
                                class="w-full flex justify-between items-center text-xs font-bold uppercase tracking-wider text-neutral-900">
                            <span>PRODUCT DETAILS & DESCRIPTION</span>
                            <span x-text="activeTab === 'desc' ? '−' : '+'" class="text-base"></span>
                        </button>
                        <div x-show="activeTab === 'desc'" class="pt-3 text-xs text-neutral-600 font-light leading-relaxed prose prose-sm" x-cloak>
                            {!! $product->description ?? $product->short_description !!}
                        </div>
                    </div>

                    <div class="border-b border-neutral-200 py-3">
                        <button type="button" 
                                @click="activeTab = (activeTab === 'ship' ? '' : 'ship')"
                                class="w-full flex justify-between items-center text-xs font-bold uppercase tracking-wider text-neutral-900">
                            <span>SHIPPING & RETURNS</span>
                            <span x-text="activeTab === 'ship' ? '−' : '+'" class="text-base"></span>
                        </button>
                        <div x-show="activeTab === 'ship'" class="pt-3 text-xs text-neutral-600 font-light leading-relaxed space-y-2" x-cloak>
                            <p>Inside Dhaka: ৳ 80 (Delivered within 24-48 hours via Pathao Courier / Steedfast).</p>
                            <p>Outside Dhaka: ৳ 130 (Delivered within 48-72 hours via Pathao Courier / SA Paribahan / Sundarban).</p>
                            <p>You can inspect the product in front of the rider before making payment.</p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
        @endif

        <!-- Customer Reviews Section -->
        <section id="reviews" class="mt-16 pt-12 border-t border-neutral-200">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
                <div>
                    <span class="text-[11px] font-bold tracking-[0.25em] uppercase text-[#c9a66b] block mb-1">VERIFIED FEEDBACK</span>
                    <h2 class="text-2xl font-extrabold uppercase tracking-[0.15em] text-neutral-900 font-sans">
                        CUSTOMER REVIEWS ({{ $reviewCount }})
                    </h2>
                </div>
                @if($reviewCount > 0)
                    <div class="flex items-center gap-2 text-sm">
                        <span class="text-[#c9a66b] text-lg">
                            @for($i = 1; $i <= 5; $i++)
                                {{ $i <= round($avgRating) ? '★' : '☆' }}
                            @endfor
                        </span>
                        <span class="font-extrabold text-neutral-900">{{ number_format($avgRating, 1) }} / 5.0</span>
                        <span class="text-xs text-neutral-500">based on {{ $reviewCount }} approved {{ \Illuminate\Support\Str::plural('review', $reviewCount) }}</span>
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <!-- Left: Approved Reviews List -->
                <div class="lg:col-span-7 space-y-4">
                    @forelse($approvedReviews as $review)
                        <div class="p-5 bg-white border border-neutral-200 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-xs uppercase tracking-wider text-neutral-900">{{ $review->reviewer_name }}</span>
                                    <span class="px-2 py-0.5 bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold uppercase">✓ Verified Gmail</span>
                                </div>
                                <span class="text-[11px] text-neutral-400">{{ ($review->approved_at ?? $review->created_at)->format('M d, Y') }}</span>
                            </div>
                            <div class="text-[#c9a66b] text-sm leading-none">
                                @for($i = 1; $i <= 5; $i++)
                                    <span>{{ $i <= $review->rating ? '★' : '☆' }}</span>
                                @endfor
                            </div>
                            @if($review->title)
                                <h3 class="text-xs font-bold uppercase tracking-wide text-neutral-900">{{ $review->title }}</h3>
                            @endif
                            <p class="text-xs text-neutral-600 leading-relaxed">{{ $review->comment }}</p>
                        </div>
                    @empty
                        <div class="p-8 bg-[#faf8f5] border border-neutral-200 text-center space-y-2">
                            <p class="text-sm font-bold uppercase tracking-wider text-neutral-800">No approved reviews yet</p>
                            <p class="text-xs text-neutral-500">Sign in with your Gmail verification code to share your honest review of this bag!</p>
                        </div>
                    @endforelse
                </div>

                <!-- Right: Write a Review Box -->
                <div class="lg:col-span-5">
                    <div class="bg-[#faf8f5] border border-neutral-200 p-6 space-y-4">
                        <h3 class="text-sm font-bold uppercase tracking-[0.15em] text-neutral-900 font-sans pb-3 border-b border-neutral-200">
                            WRITE A REVIEW (রিভিউ দিন)
                        </h3>

                        @auth
                            @if($userReview && ! $userReview->is_approved)
                                <div class="p-3 bg-amber-50 border border-amber-200 text-amber-800 text-xs">
                                    ⏳ Your review is currently <strong>pending admin approval</strong>. You can update it below if needed.
                                </div>
                            @elseif($userReview && $userReview->is_approved)
                                <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">
                                    ✓ Your review is live! Submitting an update will send it for re-approval.
                                </div>
                            @endif

                            @if($errors->any())
                                <div class="p-3 bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
                                    @foreach($errors->all() as $err)
                                        <p>{{ $err }}</p>
                                    @endforeach
                                </div>
                            @endif

                            <form action="{{ route('product.reviews.store', $product->slug) }}" method="POST" class="space-y-4"
                                  x-data="{ rating: {{ (int) old('rating', $userReview?->rating ?? 5) }} }">
                                @csrf

                                <div class="text-[11px] text-neutral-600">
                                    Reviewing as <strong class="text-neutral-900">{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }})
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1.5">Your Rating *</label>
                                    <input type="hidden" name="rating" :value="rating">
                                    <div class="flex items-center gap-1.5">
                                        @for($star = 1; $star <= 5; $star++)
                                            <button type="button"
                                                    @click="rating = {{ $star }}"
                                                    class="text-2xl leading-none transition cursor-pointer focus:outline-none"
                                                    :class="rating >= {{ $star }} ? 'text-[#c9a66b]' : 'text-neutral-300 hover:text-[#c9a66b]'">
                                                ★
                                            </button>
                                        @endfor
                                        <span class="ml-2 text-xs font-bold text-neutral-700" x-text="rating + ' / 5'"></span>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Review Headline (Optional)</label>
                                    <input type="text" name="title" value="{{ old('title', $userReview?->title) }}"
                                           placeholder="e.g. Great canvas quality & spacious!"
                                           class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black">
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Your Review *</label>
                                    <textarea name="comment" required rows="4"
                                              placeholder="Share how the fabric, stitching, size, and delivery experience was..."
                                              class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 bg-white focus:outline-none focus:border-black">{{ old('comment', $userReview?->comment) }}</textarea>
                                </div>

                                <button type="submit"
                                        class="w-full bg-[#1c1c1c] text-white py-3.5 px-6 text-xs font-bold uppercase tracking-[0.2em] hover:bg-black transition cursor-pointer">
                                    SUBMIT REVIEW FOR APPROVAL
                                </button>
                                <p class="text-[10px] text-neutral-500 text-center">
                                    Reviews are published publicly once approved by Moutoshi Handbag admin.
                                </p>
                            </form>
                        @else
                            <div class="space-y-4 py-2">
                                <p class="text-xs text-neutral-600 leading-relaxed">
                                    To keep reviews 100% genuine, please verify your Gmail address with a 6-digit code before writing a review.
                                </p>
                                <a href="{{ route('customer.login', ['redirect' => '/products/' . $product->slug . '#reviews']) }}"
                                   class="block w-full text-center bg-[#1c1c1c] text-white py-3.5 px-6 text-xs font-bold uppercase tracking-[0.2em] hover:bg-black transition">
                                    SIGN IN WITH GMAIL TO REVIEW
                                </a>
                            </div>
                        @endauth
                    </div>
                </div>
            </div>
        </section>

        <!-- You May Also Like (Related Products) -->
        @if($relatedProducts->count() > 0)
            <div class="mt-20 pt-12 border-t border-neutral-200">
                <div class="text-center mb-10">
                    <span class="text-[11px] font-bold tracking-[0.25em] uppercase text-[#c9a66b] block mb-1">PAIR WITH</span>
                    <h2 class="text-2xl font-extrabold uppercase tracking-[0.15em] text-neutral-900 font-sans">
                        YOU MAY ALSO LIKE
                    </h2>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6">
                    @foreach($relatedProducts as $related)
                        <x-product-card :product="$related" />
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    @push('scripts')
    <script>
        if (typeof window.fbq === 'function') {
            window.fbq('track', 'ViewContent', {
                content_ids: [@json((string) $product->id)],
                content_name: @json($product->title),
                content_type: 'product',
                value: {{ (float) $product->price }},
                currency: 'BDT'
            }, @json(!empty($metaViewEventId) ? ['eventID' => $metaViewEventId] : null));
        }

        function buyNowToCheckout(productId, quantity, variant) {
            if (window.Alpine && Alpine.store('cart')) {
                Alpine.store('cart').addToCart(productId, quantity || 1, variant || '', { redirectToCheckout: true });
                return;
            }
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch('/cart/add', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    product_id: productId,
                    quantity: quantity || 1,
                    variant: variant || ''
                })
            })
            .then(() => {
                window.location.href = "{{ route('checkout.index') }}";
            })
            .catch(() => {
                window.location.href = "{{ route('checkout.index') }}";
            });
        }
    </script>
    @endpush

@endsection
