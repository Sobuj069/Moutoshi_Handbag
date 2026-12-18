@props([
    'products' => collect(),
    'singleProduct' => null,
    'compact' => false,
    'instanceId' => 'studio',
])

@php
    $studioConfig = \App\Support\CustomHoodieHelper::studioConfig();
    $sourceProducts = $singleProduct ? collect([$singleProduct]) : collect($products);

    $serializedProducts = $sourceProducts->map(function ($p) {
        return [
            'id' => (int) $p->id,
            'title' => (string) $p->title,
            'slug' => (string) $p->slug,
            'price' => (float) $p->price,
            'compare_at_price' => (float) ($p->compare_at_price ?? 0),
            'primary_image' => $p->primary_image_url,
            'short_description' => (string) ($p->short_description ?? ''),
            'variants' => $p->variants->map(fn ($v) => [
                'name' => (string) $v->name,
                'color_code' => (string) ($v->color_code ?? ''),
            ])->values()->all(),
        ];
    })->values()->all();

    $uid = preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $instanceId);
@endphp

@if(count($serializedProducts) > 0)
    <div x-data="window.createHoodieStudio(@js($serializedProducts), @js($studioConfig), {{ $singleProduct ? 'true' : 'false' }})"
         class="bg-white border border-neutral-200 shadow-sm overflow-hidden">

        <div class="grid grid-cols-1 lg:grid-cols-12">
            <!-- LEFT: LIVE INTERACTIVE HOODIE VISUAL MOCKUP -->
            <div class="lg:col-span-6 bg-gradient-to-b from-[#f6f4ef] via-[#f1ede5] to-[#e7e1d6] p-5 sm:p-8 flex flex-col justify-between relative border-b lg:border-b-0 lg:border-r border-neutral-200">

                <!-- Top Stage Controls -->
                <div class="flex items-center justify-between gap-2 z-10">
                    <span class="inline-flex items-center gap-1.5 bg-[#1c1c1c] text-[#e5c78e] text-[10px] font-bold uppercase tracking-[0.2em] px-3 py-1.5 shadow-xs">
                        <span>✦</span>
                        <span>LIVE PREVIEW</span>
                    </span>

                    <div class="inline-flex bg-white/90 backdrop-blur-xs border border-neutral-300 p-0.5 shadow-2xs">
                        <button type="button"
                                @click="setSide('front')"
                                class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider transition cursor-pointer"
                                :class="viewSide === 'front' ? 'bg-[#1c1c1c] text-white' : 'text-neutral-600 hover:text-black'">
                            Front View
                        </button>
                        <button type="button"
                                @click="setSide('back')"
                                class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider transition cursor-pointer"
                                :class="viewSide === 'back' ? 'bg-[#1c1c1c] text-white' : 'text-neutral-600 hover:text-black'">
                            Back View
                        </button>
                    </div>
                </div>

                <!-- Center SVG Garment Canvas -->
                <div class="relative my-4 sm:my-6 flex items-center justify-center">
                    <svg viewBox="0 0 440 490"
                         class="w-full max-w-[360px] sm:max-w-[400px] h-auto drop-shadow-[0_18px_28px_rgba(0,0,0,0.18)] select-none"
                         role="img"
                         :aria-label="'Live preview of ' + selectedColor.name + ' custom hoodie with text ' + (customText || 'none')">
                        <defs>
                            <!-- Main Fleece Fabric Gradient -->
                            <linearGradient id="hoodieBodyGrad_{{ $uid }}" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" :stop-color="selectedColor.highlight" />
                                <stop offset="48%" :stop-color="selectedColor.hex" />
                                <stop offset="100%" :stop-color="selectedColor.shade" />
                            </linearGradient>
                            <!-- Sleeve Shading -->
                            <linearGradient id="hoodieSleeveGrad_{{ $uid }}" x1="0%" y1="0%" x2="0%" y2="100%">
                                <stop offset="0%" :stop-color="selectedColor.hex" />
                                <stop offset="100%" :stop-color="selectedColor.shade" />
                            </linearGradient>
                            <!-- Soft Inner Hood Shadow -->
                            <linearGradient id="hoodInnerGrad_{{ $uid }}" x1="0%" y1="0%" x2="0%" y2="100%">
                                <stop offset="0%" stop-color="#000000" stop-opacity="0.52" />
                                <stop offset="100%" stop-color="#000000" stop-opacity="0.18" />
                            </linearGradient>
                            <!-- Subtle Vertical Drape Highlight -->
                            <linearGradient id="drapeSheen_{{ $uid }}" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#000000" stop-opacity="0.12" />
                                <stop offset="22%" stop-color="#ffffff" stop-opacity="0.06" />
                                <stop offset="50%" stop-color="#ffffff" stop-opacity="0.09" />
                                <stop offset="78%" stop-color="#000000" stop-opacity="0.05" />
                                <stop offset="100%" stop-color="#000000" stop-opacity="0.18" />
                            </linearGradient>
                        </defs>

                        <!-- Ground Studio Shadow -->
                        <ellipse cx="220" cy="472" rx="125" ry="10" fill="#000000" opacity="0.10" />

                        <!-- Left Sleeve -->
                        <path d="M132 104 C96 116, 68 158, 44 252 L28 368 C26 376, 32 384, 42 386 L74 391 C82 392, 89 386, 92 376 L112 276 L124 218 Z"
                              fill="url(#hoodieSleeveGrad_{{ $uid }})"
                              :stroke="selectedColor.shade"
                              stroke-width="1.4" />
                        <!-- Left Ribbed Cuff -->
                        <path d="M29 364 L90 374 L86 396 C84 401, 78 403, 72 402 L34 395 C27 394, 24 388, 25 382 Z"
                              :fill="selectedColor.shade"
                              stroke="#000000"
                              stroke-opacity="0.18"
                              stroke-width="1" />

                        <!-- Right Sleeve -->
                        <path d="M308 104 C344 116, 372 158, 396 252 L412 368 C414 376, 408 384, 398 386 L366 391 C358 392, 351 386, 348 376 L328 276 L316 218 Z"
                              fill="url(#hoodieSleeveGrad_{{ $uid }})"
                              :stroke="selectedColor.shade"
                              stroke-width="1.4" />
                        <!-- Right Ribbed Cuff -->
                        <path d="M411 364 L350 374 L354 396 C356 401, 362 403, 368 402 L406 395 C413 394, 416 388, 415 382 Z"
                              :fill="selectedColor.shade"
                              stroke="#000000"
                              stroke-opacity="0.18"
                              stroke-width="1" />

                        <!-- Main Torso Body -->
                        <path d="M132 104 L168 88 L272 88 L308 104 L322 214 L326 420 C326 428, 320 434, 312 434 L128 434 C120 434, 114 428, 114 420 L118 214 Z"
                              fill="url(#hoodieBodyGrad_{{ $uid }})"
                              :stroke="selectedColor.shade"
                              stroke-width="1.5" />

                        <!-- Soft Fabric Drape Sheen Overlay -->
                        <path d="M132 104 L168 88 L272 88 L308 104 L322 214 L326 420 C326 428, 320 434, 312 434 L128 434 C120 434, 114 428, 114 420 L118 214 Z"
                              fill="url(#drapeSheen_{{ $uid }})" />

                        <!-- Bottom Ribbed Waistband Hem -->
                        <path d="M115 416 L325 416 L324 446 C324 453, 318 458, 310 458 L130 458 C122 458, 116 453, 116 446 Z"
                              :fill="selectedColor.shade"
                              stroke="#000000"
                              stroke-opacity="0.18"
                              stroke-width="1" />
                        <!-- Waistband Rib Lines -->
                        <g stroke="#ffffff" stroke-opacity="0.08" stroke-width="1">
                            <line x1="138" y1="418" x2="138" y2="456" />
                            <line x1="164" y1="418" x2="164" y2="456" />
                            <line x1="190" y1="418" x2="190" y2="456" />
                            <line x1="220" y1="418" x2="220" y2="456" />
                            <line x1="250" y1="418" x2="250" y2="456" />
                            <line x1="276" y1="418" x2="276" y2="456" />
                            <line x1="302" y1="418" x2="302" y2="456" />
                        </g>

                        <!-- FRONT VIEW DETAILS (Hood Opening, Drawstrings, Kangaroo Pocket) -->
                        <g x-show="viewSide === 'front'">
                            <!-- Outer Hood Silhouette -->
                            <path d="M158 94 C150 54, 174 22, 220 22 C266 22, 290 54, 282 94 C272 116, 248 128, 220 128 C192 128, 168 116, 158 94 Z"
                                  fill="url(#hoodieBodyGrad_{{ $uid }})"
                                  :stroke="selectedColor.shade"
                                  stroke-width="1.6" />
                            <!-- Inner Hood Depth -->
                            <path d="M174 96 C170 64, 188 40, 220 40 C252 40, 270 64, 266 96 C256 114, 240 124, 220 124 C200 124, 184 114, 174 96 Z"
                                  :fill="selectedColor.shade" />
                            <path d="M174 96 C170 64, 188 40, 220 40 C252 40, 270 64, 266 96 C256 114, 240 124, 220 124 C200 124, 184 114, 174 96 Z"
                                  fill="url(#hoodInnerGrad_{{ $uid }})" />
                            <!-- Crossed Front Collar Rim -->
                            <path d="M168 92 C188 118, 212 127, 232 122" fill="none" :stroke="selectedColor.highlight" stroke-width="5" stroke-linecap="round" opacity="0.7" />
                            <path d="M272 92 C252 118, 228 127, 208 122" fill="none" :stroke="selectedColor.highlight" stroke-width="5" stroke-linecap="round" opacity="0.55" />

                            <!-- Drawstring Eyelets -->
                            <circle cx="204" cy="116" r="3" fill="#9ca3af" stroke="#111111" stroke-width="1" />
                            <circle cx="236" cy="116" r="3" fill="#9ca3af" stroke="#111111" stroke-width="1" />
                            <!-- Left Drawstring + Metal Aglet -->
                            <path d="M204 119 C202 146, 198 168, 201 190" fill="none" :stroke="selectedColor.name === 'Warm Cream' ? '#d4c8b4' : '#e5e7eb'" stroke-width="2.6" stroke-linecap="round" opacity="0.88" />
                            <rect x="199" y="186" width="4" height="10" rx="1.5" fill="#c9a66b" />
                            <!-- Right Drawstring + Metal Aglet -->
                            <path d="M236 119 C238 148, 242 166, 239 194" fill="none" :stroke="selectedColor.name === 'Warm Cream' ? '#d4c8b4' : '#e5e7eb'" stroke-width="2.6" stroke-linecap="round" opacity="0.88" />
                            <rect x="237" y="190" width="4" height="10" rx="1.5" fill="#c9a66b" />

                            <!-- Front Kangaroo Pocket -->
                            <path d="M156 320 L284 320 L300 404 C300 410, 296 414, 290 414 L150 414 C144 414, 140 410, 140 404 Z"
                                  :fill="selectedColor.hex"
                                  :stroke="selectedColor.shade"
                                  stroke-width="1.5" />
                            <!-- Pocket Side Openings & Stitching -->
                            <path d="M156 320 L142 368 L140 404" fill="none" stroke="#000000" stroke-opacity="0.28" stroke-width="2" />
                            <path d="M284 320 L298 368 L300 404" fill="none" stroke="#000000" stroke-opacity="0.28" stroke-width="2" />
                            <path d="M159 324 L281 324 L295 408 L145 408 Z" fill="none" stroke="#ffffff" stroke-opacity="0.14" stroke-width="1" stroke-dasharray="3 3" />
                        </g>

                        <!-- BACK VIEW DETAILS (Draped Back Hood & Clean Broad Back Canvas) -->
                        <g x-show="viewSide === 'back'" x-cloak>
                            <!-- Draped Hood Resting on Upper Back -->
                            <path d="M158 92 C154 46, 178 24, 220 24 C262 24, 286 46, 282 92 C284 128, 266 154, 220 156 C174 154, 156 128, 158 92 Z"
                                  fill="url(#hoodieBodyGrad_{{ $uid }})"
                                  :stroke="selectedColor.shade"
                                  stroke-width="1.8" />
                            <!-- Hood Center Seam Line -->
                            <path d="M220 26 L220 154" fill="none" stroke="#000000" stroke-opacity="0.2" stroke-width="1.5" />
                            <path d="M222 26 L222 154" fill="none" stroke="#ffffff" stroke-opacity="0.1" stroke-width="1" />
                            <!-- Subtle Hood Drop Shadow on Back -->
                            <path d="M164 140 C186 164, 254 164, 276 140" fill="none" stroke="#000000" stroke-opacity="0.2" stroke-width="5" stroke-linecap="round" />
                        </g>

                        <!-- Shoulder & Armhole Seam Lines -->
                        <path d="M132 104 C138 148, 134 188, 124 218" fill="none" stroke="#000000" stroke-opacity="0.18" stroke-width="1.3" />
                        <path d="M308 104 C302 148, 306 188, 316 218" fill="none" stroke="#000000" stroke-opacity="0.18" stroke-width="1.3" />

                        <!-- LIVE CUSTOM PRINT OVERLAY (FRONT CHEST) -->
                        <g x-show="viewSide === 'front' && placement === 'Front Chest'">
                            <!-- Subtle dashed print zone guide when typing -->
                            <rect x="142" y="182" width="156" height="86" rx="4"
                                  fill="none"
                                  :stroke="textColor.hex"
                                  stroke-opacity="0.18"
                                  stroke-width="1"
                                  stroke-dasharray="4 4"
                                  x-show="displayText.length === 0" />
                            <text x="220" y="232"
                                  text-anchor="middle"
                                  dominant-baseline="middle"
                                  :fill="textColor.hex"
                                  :style="computedTextStyle('front-center')"
                                  x-text="displayText || 'YOUR NAME'">
                            </text>
                            <text x="220" y="256"
                                  text-anchor="middle"
                                  :fill="textColor.hex"
                                  opacity="0.65"
                                  font-size="8.5"
                                  letter-spacing="2.2"
                                  font-family="'Jost', sans-serif"
                                  font-weight="600"
                                  x-show="subText.trim().length > 0"
                                  x-text="subText.trim().toUpperCase()">
                            </text>
                        </g>

                        <!-- LIVE CUSTOM PRINT OVERLAY (LEFT CHEST POCKET CREST) -->
                        <g x-show="viewSide === 'front' && placement === 'Left Pocket'" x-cloak>
                            <text x="262" y="206"
                                  text-anchor="middle"
                                  dominant-baseline="middle"
                                  :fill="textColor.hex"
                                  :style="computedTextStyle('left-pocket')"
                                  x-text="displayText || 'NAME'">
                            </text>
                            <text x="262" y="222"
                                  text-anchor="middle"
                                  :fill="textColor.hex"
                                  opacity="0.7"
                                  font-size="6.5"
                                  letter-spacing="1.6"
                                  font-family="'Jost', sans-serif"
                                  font-weight="600"
                                  x-show="subText.trim().length > 0"
                                  x-text="subText.trim().toUpperCase()">
                            </text>
                        </g>

                        <!-- LIVE CUSTOM PRINT OVERLAY (BACK LARGE STATEMENT PRINT) -->
                        <g x-show="viewSide === 'back' && placement === 'Back Large'" x-cloak>
                            <text x="220" y="236"
                                  text-anchor="middle"
                                  dominant-baseline="middle"
                                  :fill="textColor.hex"
                                  :style="computedTextStyle('back-large')"
                                  x-text="displayText || 'YOUR WORD'">
                            </text>
                            <text x="220" y="266"
                                  text-anchor="middle"
                                  :fill="textColor.hex"
                                  opacity="0.72"
                                  font-size="10"
                                  letter-spacing="3"
                                  font-family="'Jost', sans-serif"
                                  font-weight="600"
                                  x-show="subText.trim().length > 0"
                                  x-text="subText.trim().toUpperCase()">
                            </text>
                        </g>

                        <!-- HINT WHEN VIEWING OPPOSITE SIDE OF PRINT -->
                        <g x-show="(viewSide === 'back' && placement !== 'Back Large') || (viewSide === 'front' && placement === 'Back Large')" x-cloak>
                            <rect x="132" y="220" width="176" height="32" rx="16" fill="#000000" fill-opacity="0.45" />
                            <text x="220" y="240" text-anchor="middle" fill="#ffffff" font-size="10" font-family="'Jost', sans-serif" font-weight="600" letter-spacing="1">
                                Print is on <tspan x-text="placement === 'Back Large' ? 'Back Side' : 'Front Side'"></tspan>
                            </text>
                        </g>
                    </svg>
                </div>

                <!-- Live Spec Summary Strip -->
                <div class="bg-white/90 backdrop-blur-xs border border-neutral-200 px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                    <div class="flex flex-wrap items-center gap-1.5 text-neutral-700 font-medium">
                        <span class="w-3 h-3 rounded-full border border-neutral-400 inline-block" :style="'background:' + selectedColor.hex"></span>
                        <span class="font-bold text-neutral-900" x-text="selectedColor.name"></span>
                        <span>•</span>
                        <span>Size <strong x-text="selectedSize.code"></strong></span>
                        <span>•</span>
                        <span x-text="placement"></span>
                        <span>•</span>
                        <span x-text="selectedFont.label"></span>
                    </div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">
                        ✓ Free Custom Print Included
                    </span>
                </div>
            </div>

            <!-- RIGHT: CUSTOMIZATION STUDIO CONTROLS -->
            <div class="lg:col-span-6 p-5 sm:p-8 flex flex-col justify-between space-y-5">
                <div class="space-y-5">

                    <!-- 1. Hoodie Style Selector (Shown when multiple hoodies available) -->
                    <div x-show="!isSingleProduct && products.length > 1">
                        <label class="block text-[11px] font-bold uppercase tracking-[0.18em] text-neutral-800 mb-2">
                            1. Select Hoodie Style (হুডি স্টাইল বাছাই করুন)
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <template x-for="prod in products" :key="prod.id">
                                <button type="button"
                                        @click="selectProduct(prod)"
                                        class="flex sm:flex-col items-center sm:items-start gap-2.5 p-2.5 border text-left transition cursor-pointer"
                                        :class="activeProduct.id === prod.id ? 'border-[#1c1c1c] bg-[#faf8f4] ring-1 ring-[#1c1c1c]' : 'border-neutral-200 hover:border-neutral-400 bg-white'">
                                    <img :src="prod.primary_image" :alt="prod.title"
                                         class="w-11 h-12 sm:w-full sm:h-20 object-cover border border-neutral-200 bg-neutral-100 shrink-0">
                                    <div class="min-w-0 flex-1 w-full">
                                        <p class="text-[11px] font-bold text-neutral-900 line-clamp-1 uppercase" x-text="prod.title.replace('Moutoshi ', '')"></p>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="text-xs font-extrabold text-[#1c1c1c]" x-text="'৳ ' + Number(prod.price).toLocaleString()"></span>
                                            <span x-show="prod.compare_at_price > prod.price"
                                                  class="text-[10px] text-neutral-400 line-through"
                                                  x-text="'৳ ' + Number(prod.compare_at_price).toLocaleString()"></span>
                                        </div>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- 2. Custom Name / Favorite Word Input -->
                    <div class="p-4 bg-[#faf8f4] border border-[#e6dccb] space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <label :for="'hoodie_custom_text_{{ $uid }}'" class="text-[11px] font-bold uppercase tracking-[0.16em] text-neutral-900">
                                ✨ Your Name / Favorite Word (নিজের নাম বা প্রিয় শব্দ লিখুন)
                            </label>
                            <span class="text-[10px] font-mono text-neutral-500" x-text="customText.length + ' / 24'"></span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                            <div class="sm:col-span-8">
                                <input type="text"
                                       :id="'hoodie_custom_text_{{ $uid }}'"
                                       x-model="customText"
                                       maxlength="24"
                                       placeholder="e.g. SOBUJ, QUEEN, ভালোবাসা..."
                                       class="w-full px-3.5 py-2.5 text-sm font-bold text-neutral-900 bg-white border-2 border-neutral-300 focus:border-[#1c1c1c] focus:outline-none">
                            </div>
                            <div class="sm:col-span-4">
                                <input type="text"
                                       x-model="subText"
                                       maxlength="16"
                                       placeholder="Subtext (opt) e.g. 99"
                                       class="w-full px-3 py-2.5 text-xs font-semibold text-neutral-800 bg-white border border-neutral-300 focus:border-[#1c1c1c] focus:outline-none">
                            </div>
                        </div>

                        <!-- Quick Word Inspiration Chips -->
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-[10px] font-semibold uppercase tracking-wider text-neutral-500 mr-1">Ideas:</span>
                            <template x-for="word in studio.presets" :key="word">
                                <button type="button"
                                        @click="customText = word"
                                        class="px-2 py-0.5 text-[10px] font-bold border border-neutral-300 bg-white hover:border-[#1c1c1c] hover:bg-[#1c1c1c] hover:text-white transition cursor-pointer"
                                        x-text="word"></button>
                            </template>
                            <button type="button"
                                    x-show="customText.length > 0 || subText.length > 0"
                                    @click="customText = ''; subText = ''"
                                    class="px-2 py-0.5 text-[10px] font-semibold text-red-600 hover:underline cursor-pointer">
                                Clear (Plain)
                            </button>
                        </div>
                    </div>

                    <!-- 3. Hoodie Fabric Color & Size Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <!-- Hoodie Color Swatches -->
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-[0.16em] text-neutral-800 mb-2">
                                Hoodie Color: <span class="text-[#85622a]" x-text="selectedColor.name"></span>
                            </label>
                            <div class="flex flex-wrap gap-2.5">
                                <template x-for="col in studio.colors" :key="col.name">
                                    <button type="button"
                                            @click="selectColor(col)"
                                            :title="col.name"
                                            :aria-label="'Select hoodie color ' + col.name"
                                            class="w-8 h-8 rounded-full border-2 transition-transform cursor-pointer flex items-center justify-center"
                                            :style="'background-color:' + col.hex"
                                            :class="selectedColor.name === col.name ? 'border-[#c9a66b] ring-2 ring-[#1c1c1c] scale-110' : 'border-neutral-300 hover:scale-105'">
                                        <span x-show="selectedColor.name === col.name"
                                              class="text-[11px] font-black"
                                              :class="col.name === 'Warm Cream' ? 'text-neutral-900' : 'text-white'">✓</span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Hoodie Size Pills -->
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label class="text-[11px] font-bold uppercase tracking-[0.16em] text-neutral-800">
                                    Size: <span class="text-[#85622a]" x-text="selectedSize.code"></span>
                                </label>
                                <span class="text-[10px] text-neutral-500 font-medium"
                                      x-text="'Chest ' + selectedSize.chest + ' • Len ' + selectedSize.length"></span>
                            </div>
                            <div class="grid grid-cols-5 gap-1.5">
                                <template x-for="sz in studio.sizes" :key="sz.code">
                                    <button type="button"
                                            @click="selectedSize = sz"
                                            class="py-2 text-xs font-bold uppercase border transition cursor-pointer"
                                            :class="selectedSize.code === sz.code ? 'bg-[#1c1c1c] text-white border-[#1c1c1c]' : 'bg-white text-neutral-800 border-neutral-300 hover:border-black'"
                                            x-text="sz.code"></button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Print Placement, Font Style & Print Ink Color -->
                    <div class="space-y-3.5 pt-1 border-t border-neutral-200">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Print Placement -->
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-[0.16em] text-neutral-800 mb-1.5">
                                    Print Placement
                                </label>
                                <div class="grid grid-cols-3 gap-1.5">
                                    <template x-for="pl in studio.placements" :key="pl.id">
                                        <button type="button"
                                                @click="selectPlacement(pl)"
                                                class="py-2 px-1.5 text-[10px] font-bold uppercase tracking-wide border transition cursor-pointer text-center"
                                                :class="placement === pl.id ? 'bg-[#1c1c1c] text-[#e5c78e] border-[#1c1c1c]' : 'bg-white text-neutral-700 border-neutral-300 hover:border-black'"
                                                x-text="pl.label"></button>
                                    </template>
                                </div>
                            </div>

                            <!-- Print Ink Color & Text Scale -->
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="text-[11px] font-bold uppercase tracking-[0.16em] text-neutral-800">
                                        Ink: <span class="text-[#85622a]" x-text="textColor.name"></span>
                                    </label>
                                    <div class="inline-flex items-center gap-1 text-[10px]">
                                        <button type="button" @click="textScale = 'sm'" class="px-1.5 py-0.5 border cursor-pointer font-bold" :class="textScale === 'sm' ? 'bg-black text-white border-black' : 'border-neutral-300 text-neutral-600'">S</button>
                                        <button type="button" @click="textScale = 'md'" class="px-1.5 py-0.5 border cursor-pointer font-bold" :class="textScale === 'md' ? 'bg-black text-white border-black' : 'border-neutral-300 text-neutral-600'">M</button>
                                        <button type="button" @click="textScale = 'lg'" class="px-1.5 py-0.5 border cursor-pointer font-bold" :class="textScale === 'lg' ? 'bg-black text-white border-black' : 'border-neutral-300 text-neutral-600'">L</button>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <template x-for="tc in studio.textColors" :key="tc.name">
                                        <button type="button"
                                                @click="textColor = tc"
                                                :title="tc.name"
                                                :aria-label="'Select print color ' + tc.name"
                                                class="w-7 h-7 rounded-full border-2 transition cursor-pointer flex items-center justify-center shadow-2xs"
                                                :style="'background-color:' + tc.hex"
                                                :class="textColor.name === tc.name ? 'border-[#c9a66b] ring-2 ring-[#1c1c1c] scale-110' : 'border-neutral-300 hover:scale-105'">
                                            <span x-show="textColor.name === tc.name"
                                                  class="text-[10px] font-black"
                                                  :class="tc.hex === '#FFFFFF' || tc.hex === '#E5C78E' ? 'text-neutral-900' : 'text-white'">✓</span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Font Style Selector -->
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-[0.16em] text-neutral-800 mb-1.5">
                                Typography Font Style
                            </label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                                <template x-for="f in studio.fonts" :key="f.id">
                                    <button type="button"
                                            @click="selectedFont = f"
                                            class="py-2 px-2 text-xs border transition cursor-pointer text-center truncate"
                                            :style="'font-family:' + f.css + '; font-weight:' + f.weight + '; font-style:' + f.style"
                                            :class="selectedFont.id === f.id ? 'bg-[#1c1c1c] text-white border-[#1c1c1c]' : 'bg-white text-neutral-800 border-neutral-300 hover:border-black'"
                                            x-text="f.label"></button>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 5. Price, Quantity & Dual Order CTAs -->
                <div class="pt-4 border-t border-neutral-200 space-y-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <span class="block text-[10px] uppercase tracking-wider font-bold text-neutral-500">Custom Hoodie Price</span>
                            <div class="flex items-baseline gap-2">
                                <span class="text-2xl font-extrabold text-[#1c1c1c]" x-text="'৳ ' + (Number(activeProduct.price || 0) * quantity).toLocaleString()"></span>
                                <span x-show="activeProduct.compare_at_price > activeProduct.price"
                                      class="text-sm text-neutral-400 line-through"
                                      x-text="'৳ ' + (Number(activeProduct.compare_at_price || 0) * quantity).toLocaleString()"></span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-600">Qty:</span>
                            <div class="flex items-center border border-neutral-300">
                                <button type="button" @click="if (quantity > 1) quantity--" aria-label="Decrease quantity" class="px-3 py-1.5 text-sm hover:bg-neutral-100 cursor-pointer">−</button>
                                <span class="px-3.5 py-1.5 text-xs font-extrabold text-neutral-900" x-text="quantity"></span>
                                <button type="button" @click="quantity++" aria-label="Increase quantity" class="px-3 py-1.5 text-sm hover:bg-neutral-100 cursor-pointer">+</button>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <button type="button"
                                @click="addCustomToBag()"
                                class="w-full border-2 border-[#1c1c1c] text-[#1c1c1c] py-3.5 px-4 text-xs font-extrabold uppercase tracking-[0.16em] hover:bg-neutral-100 transition text-center cursor-pointer">
                            ADD CUSTOM HOODIE TO BAG
                        </button>
                        <button type="button"
                                @click="orderCustomNow()"
                                class="w-full bg-[#1c1c1c] text-white py-3.5 px-4 text-xs font-extrabold uppercase tracking-[0.16em] hover:bg-[#85622a] transition text-center shadow-md cursor-pointer">
                            BUY IT NOW (ক্যাশ অন ডেলিভারি)
                        </button>
                    </div>

                    <p class="text-[11px] text-neutral-500 text-center">
                        🇧🇩 Cash on Delivery all over Bangladesh • 350 GSM Brushed Fleece • English &amp; বাংলা Custom Print
                    </p>
                </div>
            </div>
        </div>
    </div>

    @once
        @push('scripts')
        <script>
            window.createHoodieStudio = function (products, studio, isSingleProduct) {
                const initialProduct = products[0] || { id: 0, title: 'Custom Hoodie', price: 1290, compare_at_price: 1650, primary_image: '' };
                const firstVariantName = (initialProduct.variants && initialProduct.variants[0]) ? initialProduct.variants[0].name : '';
                const matchedColor = studio.colors.find(c => c.name.toLowerCase() === firstVariantName.toLowerCase()) || studio.colors[0];
                const defaultTextObj = studio.textColors.find(tc => tc.hex.toLowerCase() === (matchedColor.defaultText || '#FFFFFF').toLowerCase()) || studio.textColors[0];

                return {
                    products: products,
                    studio: studio,
                    isSingleProduct: Boolean(isSingleProduct),
                    activeProduct: initialProduct,
                    selectedColor: matchedColor,
                    selectedSize: studio.sizes[2] || studio.sizes[0], // Default L
                    placement: 'Front Chest',
                    viewSide: 'front',
                    selectedFont: studio.fonts[0],
                    textColor: defaultTextObj,
                    textScale: 'md',
                    customText: 'MOUTOSHI',
                    subText: '',
                    quantity: 1,

                    get fullCustomText() {
                        const main = (this.customText || '').trim();
                        const sub = (this.subText || '').trim();
                        if (main && sub) return main + ' / ' + sub;
                        return main || sub;
                    },

                    get displayText() {
                        const raw = (this.customText || '').trim();
                        if (!raw) return '';
                        return this.selectedFont.transform === 'uppercase' ? raw.toUpperCase() : raw;
                    },

                    selectProduct(prod) {
                        this.activeProduct = prod;
                        if (prod.variants && prod.variants.length > 0) {
                            const match = this.studio.colors.find(c => c.name.toLowerCase() === prod.variants[0].name.toLowerCase());
                            if (match) this.selectColor(match);
                        }
                    },

                    selectColor(col) {
                        this.selectedColor = col;
                        // Keep high contrast automatically when switching between light cream and dark fabrics
                        if (col.name === 'Warm Cream' && (this.textColor.hex === '#FFFFFF' || this.textColor.hex === '#E5C78E')) {
                            this.textColor = this.studio.textColors.find(tc => tc.hex === '#18181B') || this.textColor;
                        } else if (col.name !== 'Warm Cream' && this.textColor.hex === '#18181B') {
                            this.textColor = this.studio.textColors.find(tc => tc.hex === '#FFFFFF') || this.textColor;
                        }
                    },

                    selectPlacement(pl) {
                        this.placement = pl.id;
                        this.viewSide = pl.side;
                    },

                    setSide(side) {
                        this.viewSide = side;
                    },

                    computedTextStyle(zone) {
                        const textLen = Math.max(1, (this.displayText || 'YOUR NAME').length);
                        const scaleMult = this.textScale === 'sm' ? 0.84 : (this.textScale === 'lg' ? 1.18 : 1.0);
                        let baseSize = 24;

                        if (zone === 'left-pocket') {
                            baseSize = textLen <= 5 ? 13.5 : (textLen <= 10 ? 10.5 : (textLen <= 16 ? 8.5 : 7));
                        } else if (zone === 'back-large') {
                            baseSize = textLen <= 6 ? 34 : (textLen <= 10 ? 27 : (textLen <= 15 ? 21 : 16.5));
                        } else {
                            // front-center
                            baseSize = textLen <= 6 ? 27 : (textLen <= 10 ? 22 : (textLen <= 15 ? 17.5 : 14));
                        }

                        const px = Math.max(7, Math.round(baseSize * scaleMult * 10) / 10);
                        return `font-family: ${this.selectedFont.css}; font-weight: ${this.selectedFont.weight}; font-style: ${this.selectedFont.style}; font-size: ${px}px; letter-spacing: ${this.selectedFont.tracking};`;
                    },

                    buildCustomizationPayload() {
                        const txt = this.fullCustomText;
                        return {
                            custom_text: txt,
                            custom_size: this.selectedSize.code,
                            custom_color: this.selectedColor.name,
                            custom_placement: txt ? this.placement : '',
                            custom_font: txt ? this.selectedFont.id : '',
                            custom_text_color: txt ? this.textColor.name : '',
                        };
                    },

                    buildVariantSummary() {
                        const c = this.buildCustomizationPayload();
                        let parts = [c.custom_color, 'Size: ' + c.custom_size];
                        if (c.custom_text) {
                            parts.push(`Custom: "${c.custom_text}" (${c.custom_placement}, ${c.custom_text_color}, ${c.custom_font})`);
                        } else {
                            parts.push('Plain (No Print)');
                        }
                        return parts.join(' • ');
                    },

                    addCustomToBag() {
                        if (!this.activeProduct || !this.activeProduct.id) return;
                        const customization = this.buildCustomizationPayload();
                        const summary = this.buildVariantSummary();
                        if (window.Alpine && Alpine.store('cart')) {
                            Alpine.store('cart').addToCart(this.activeProduct.id, this.quantity, summary, {
                                customization: customization,
                            });
                        }
                    },

                    orderCustomNow() {
                        if (!this.activeProduct || !this.activeProduct.id) return;
                        const customization = this.buildCustomizationPayload();
                        const summary = this.buildVariantSummary();
                        if (window.Alpine && Alpine.store('cart')) {
                            Alpine.store('cart').openBuyNow({
                                ...this.activeProduct,
                                quantity: this.quantity,
                            }, summary, customization);
                        }
                    },
                };
            };
        </script>
        @endpush
    @endonce
@endif
