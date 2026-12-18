@extends('admin.layouts.admin')

@section('title', 'Order #' . $order->order_number)
@section('header_title', 'Order Details #' . $order->order_number)

@section('content')

    <div class="mb-6 flex flex-col sm:flex-row justify-between sm:items-center gap-4">
        <div>
            <a href="{{ route('admin.orders.index') }}" class="text-xs text-neutral-500 hover:text-black uppercase tracking-wider font-bold">
                ← Back to Orders
            </a>
            <h2 class="text-xl font-extrabold text-neutral-900 font-sans mt-1">
                Order #{{ $order->order_number }}
            </h2>
            <span class="text-xs text-neutral-400">Placed on {{ $order->created_at->format('M d, Y h:i A') }}</span>
        </div>

        @php
            $waService = app(\App\Services\WhatsAppNotificationService::class);
            $waOrderLink = $waService->buildDirectChatUrl($order);
            $waInvoiceImgUrl = $waService->invoiceImageUrl($order);
        @endphp
        <div class="flex flex-wrap items-center gap-2.5" x-data="{
            busyWa: false,
            waStatus: '',
            async sendInvoiceImageToWhatsApp() {
                this.busyWa = true;
                this.waStatus = '';
                const imgUrl = @js($waInvoiceImgUrl);
                const waUrl = @js($waOrderLink);
                try {
                    const res = await fetch(imgUrl, { credentials: 'same-origin' });
                    const blob = await res.blob();
                    let copied = false;
                    if (navigator.clipboard && typeof ClipboardItem !== 'undefined' && window.isSecureContext) {
                        await navigator.clipboard.write([new ClipboardItem({ 'image/png': blob })]);
                        copied = true;
                    }
                    if (waUrl) window.open(waUrl, '_blank', 'noopener,noreferrer');
                    this.waStatus = copied ? '✓ Image Copied! Ctrl+V in WA' : '⬇️ Opened WA';
                } catch (e) {
                    if (waUrl) window.open(waUrl, '_blank', 'noopener,noreferrer');
                } finally {
                    this.busyWa = false;
                    setTimeout(() => { this.waStatus = ''; }, 3500);
                }
            }
        }">
            @if($waOrderLink)
                <button type="button" @click="sendInvoiceImageToWhatsApp()" :disabled="busyWa"
                        class="px-4 py-2 bg-emerald-600 text-white text-xs font-bold uppercase tracking-wider hover:bg-emerald-700 transition rounded-xs flex items-center gap-2 cursor-pointer">
                    <span x-text="busyWa ? 'Copying Invoice...' : (waStatus || '🖼️ WhatsApp Invoice Image')"></span>
                </button>
                <a href="{{ $waInvoiceImgUrl }}?download=1"
                   class="px-3.5 py-2 bg-white border border-neutral-300 text-neutral-800 text-xs font-bold uppercase tracking-wider hover:border-black transition rounded-xs flex items-center gap-1.5">
                    ⬇️ Invoice PNG
                </a>
            @endif
            <a href="{{ route('admin.orders.invoice', $order->id) }}" target="_blank"
               class="px-4 py-2 bg-neutral-800 text-white text-xs font-bold uppercase tracking-wider hover:bg-black transition rounded-xs flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                Print Invoice
            </a>
            <form action="{{ route('admin.orders.block', $order->id) }}" method="POST"
                  onsubmit="return confirm('Block {{ $order->customer_phone }} (and IP) from placing future orders?')">
                @csrf
                <button type="submit"
                        class="px-3.5 py-2 bg-red-50 border border-red-200 text-red-700 hover:bg-red-100 text-xs font-bold uppercase tracking-wider transition rounded-xs cursor-pointer">
                    🚫 Block Phone/IP
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left: Ordered Items & Costs (2 cols) -->
        <div class="lg:col-span-2 space-y-6">
            @php
                $editableItems = $order->items->map(fn ($it) => [
                    'product_id' => $it->product_id,
                    'product_name' => $it->product_name,
                    'variant_name' => $it->variant_name ?? '',
                    'price' => (float) $it->price,
                    'quantity' => (int) $it->quantity,
                    'image_url' => $it->image_url,
                    'resolved_url' => $it->resolved_image_url,
                ])->values();
            @endphp

            <!-- Items Table + Inline Editor -->
            <div class="bg-white border border-neutral-200 rounded-xs shadow-2xs overflow-hidden"
                 x-data="{
                     editing: false,
                     items: {{ json_encode($editableItems) }},
                     catalog: {{ json_encode($catalogProducts) }},
                     deliveryCharge: {{ (float) $order->delivery_charge }},
                     discount: {{ (float) $order->discount }},
                     selectedProductId: '',
                     addSelectedProduct() {
                         if (!this.selectedProductId) return;
                         const p = this.catalog.find(c => String(c.id) === String(this.selectedProductId));
                         if (!p) return;
                         this.items.push({
                             product_id: p.id,
                             product_name: p.title,
                             variant_name: '',
                             price: p.price,
                             quantity: 1,
                             image_url: p.image_url,
                             resolved_url: p.image_url
                         });
                         this.selectedProductId = '';
                     },
                     removeItem(idx) {
                         if (this.items.length > 1) {
                             this.items.splice(idx, 1);
                         }
                     },
                     get calcSubtotal() {
                         return this.items.reduce((sum, it) => sum + ((parseFloat(it.price) || 0) * (parseInt(it.quantity) || 1)), 0);
                     },
                     get calcTotal() {
                         return Math.max(0, this.calcSubtotal + (parseFloat(this.deliveryCharge) || 0) - (parseFloat(this.discount) || 0));
                     }
                 }">
                <div class="p-6 border-b border-neutral-200 flex items-center justify-between gap-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900 font-sans">
                        ITEMS IN THIS ORDER (<span x-text="items.length"></span>)
                    </h3>
                    <button type="button" @click="editing = !editing"
                            class="px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider border border-neutral-300 hover:border-black rounded-xs transition cursor-pointer"
                            :class="editing ? 'bg-neutral-900 text-white border-black' : 'bg-white text-neutral-800'">
                        <span x-text="editing ? 'Cancel Edit' : '✏️ Edit Items / Price'"></span>
                    </button>
                </div>

                <!-- Read Mode -->
                <div x-show="!editing">
                    <div class="p-6 divide-y divide-neutral-200">
                        @foreach($order->items as $item)
                            <div class="py-4 first:pt-0 last:pb-0 flex items-center justify-between text-xs gap-4">
                                <div class="flex items-center gap-4 min-w-0">
                                    <img src="{{ $item->resolved_image_url }}"
                                         onerror="this.onerror=null; this.src='{{ asset('assets/images/logo.png') }}';"
                                         alt="{{ $item->product_name }}"
                                         class="w-14 h-16 object-cover border border-neutral-200 bg-neutral-50 rounded-xs shrink-0">
                                    <div class="min-w-0">
                                        <h4 class="font-bold text-neutral-900 uppercase">{{ $item->product_name }}</h4>
                                        @if($item->variant_name)
                                            <p class="text-[11px] text-neutral-600">{{ $item->variant_name }}</p>
                                        @endif
                                        @if($item->custom_text)
                                            <div class="mt-1.5 inline-flex flex-wrap items-center gap-1.5 px-2.5 py-1 bg-amber-50 border border-amber-300 text-amber-950 rounded-xs text-[11px] font-bold">
                                                <span>🎨 CUSTOM PRINT:</span>
                                                <span class="px-1.5 py-0.5 bg-amber-200/80 text-neutral-950 rounded-xs">"{{ $item->custom_text }}"</span>
                                                @if(is_array($item->customization_json))
                                                    @if(!empty($item->customization_json['size']))
                                                        <span class="text-[10px] font-semibold">Size {{ $item->customization_json['size'] }}</span>
                                                    @endif
                                                    @if(!empty($item->customization_json['placement']))
                                                        <span class="text-[10px] font-semibold">• {{ $item->customization_json['placement'] }}</span>
                                                    @endif
                                                    @if(!empty($item->customization_json['text_color']))
                                                        <span class="text-[10px] font-semibold">• {{ $item->customization_json['text_color'] }}</span>
                                                    @endif
                                                    @if(!empty($item->customization_json['font']))
                                                        <span class="text-[10px] font-semibold">• {{ $item->customization_json['font'] }}</span>
                                                    @endif
                                                @endif
                                            </div>
                                        @endif
                                        <p class="text-neutral-500 mt-1">
                                            Qty: {{ $item->quantity }} × ৳ {{ number_format($item->price, 0) }}
                                        </p>
                                    </div>
                                </div>
                                <span class="font-extrabold text-neutral-900 text-sm shrink-0">
                                    ৳ {{ number_format($item->total, 0) }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <!-- Totals -->
                    <div class="p-6 bg-neutral-50 border-t border-neutral-200 space-y-2 text-xs">
                        <div class="flex justify-between text-neutral-600">
                            <span>Items Subtotal:</span>
                            <span class="font-bold text-neutral-900">৳ {{ number_format($order->subtotal, 0) }}</span>
                        </div>
                        <div class="flex justify-between text-neutral-600">
                            <span>Delivery Fee:</span>
                            <span class="font-bold text-neutral-900">৳ {{ number_format($order->delivery_charge, 0) }}</span>
                        </div>
                        @if($order->discount > 0)
                            <div class="flex justify-between text-green-700">
                                <span>Discount:</span>
                                <span class="font-bold">- ৳ {{ number_format($order->discount, 0) }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between text-base font-extrabold text-neutral-950 pt-3 border-t border-neutral-200">
                            <span>Total Due:</span>
                            <span>৳ {{ number_format($order->total, 0) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Edit Mode -->
                <form x-show="editing" x-cloak action="{{ route('admin.orders.update-items', $order->id) }}" method="POST">
                    @csrf
                    <div class="p-6 space-y-4">
                        <template x-for="(item, idx) in items" :key="idx">
                            <div class="p-3.5 bg-neutral-50 border border-neutral-200 rounded-xs space-y-3 text-xs">
                                <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.product_id">
                                <input type="hidden" :name="`items[${idx}][image_url]`" :value="item.image_url">

                                <div class="flex items-start gap-3">
                                    <img :src="item.resolved_url || '{{ asset('assets/images/logo.png') }}'"
                                         onerror="this.onerror=null; this.src='{{ asset('assets/images/logo.png') }}';"
                                         class="w-12 h-14 object-cover border border-neutral-200 bg-white rounded-xs shrink-0">
                                    <div class="flex-1 grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                                        <div class="sm:col-span-5">
                                            <label class="block text-[10px] font-bold uppercase text-neutral-500 mb-1">Product Name *</label>
                                            <input type="text" :name="`items[${idx}][product_name]`" x-model="item.product_name" required
                                                   class="w-full text-xs px-2.5 py-2 border border-neutral-300 bg-white rounded-xs focus:outline-none focus:border-black">
                                        </div>
                                        <div class="sm:col-span-3">
                                            <label class="block text-[10px] font-bold uppercase text-neutral-500 mb-1">Variant / Color</label>
                                            <input type="text" :name="`items[${idx}][variant_name]`" x-model="item.variant_name" placeholder="Default"
                                                   class="w-full text-xs px-2.5 py-2 border border-neutral-300 bg-white rounded-xs focus:outline-none focus:border-black">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-[10px] font-bold uppercase text-neutral-500 mb-1">Price (৳) *</label>
                                            <input type="number" step="0.01" min="0" :name="`items[${idx}][price]`" x-model="item.price" required
                                                   class="w-full text-xs px-2.5 py-2 border border-neutral-300 bg-white rounded-xs focus:outline-none focus:border-black font-bold">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-[10px] font-bold uppercase text-neutral-500 mb-1">Qty *</label>
                                            <div class="flex items-center gap-1">
                                                <input type="number" min="1" :name="`items[${idx}][quantity]`" x-model="item.quantity" required
                                                       class="w-full text-xs px-2.5 py-2 border border-neutral-300 bg-white rounded-xs focus:outline-none focus:border-black font-bold">
                                                <button type="button" x-show="items.length > 1" @click="removeItem(idx)"
                                                        title="Remove item"
                                                        class="px-2 py-2 bg-red-50 hover:bg-red-600 text-red-600 hover:text-white border border-red-200 rounded-xs transition cursor-pointer">
                                                    ✕
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- Add Product Row -->
                        <div class="p-3.5 bg-blue-50/50 border border-dashed border-blue-300 rounded-xs flex flex-col sm:flex-row items-stretch sm:items-center gap-2 text-xs">
                            <select x-model="selectedProductId" class="flex-1 text-xs px-3 py-2 border border-neutral-300 bg-white rounded-xs focus:outline-none focus:border-black">
                                <option value="">-- Add another product to this order --</option>
                                <template x-for="p in catalog" :key="p.id">
                                    <option :value="p.id" x-text="p.title + ' (৳ ' + Math.round(p.price) + ')'"></option>
                                </template>
                            </select>
                            <button type="button" @click="addSelectedProduct()"
                                    class="px-4 py-2 bg-neutral-800 hover:bg-black text-white font-bold uppercase tracking-wider rounded-xs shrink-0 cursor-pointer">
                                + Add Product
                            </button>
                        </div>

                        <!-- Delivery Fee & Discount -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-neutral-200">
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-neutral-600 mb-1">Delivery Fee (৳) *</label>
                                <input type="number" step="0.01" min="0" name="delivery_charge" x-model="deliveryCharge" required
                                       class="w-full text-xs px-3 py-2 border border-neutral-300 bg-white rounded-xs focus:outline-none focus:border-black font-bold">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-neutral-600 mb-1">Discount (৳)</label>
                                <input type="number" step="0.01" min="0" name="discount" x-model="discount"
                                       class="w-full text-xs px-3 py-2 border border-neutral-300 bg-white rounded-xs focus:outline-none focus:border-black font-bold">
                            </div>
                        </div>
                    </div>

                    <div class="p-6 bg-neutral-50 border-t border-neutral-200 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4 text-xs">
                        <div>
                            <span class="text-neutral-500">Updated Subtotal: <strong class="text-neutral-900" x-text="'৳ ' + Math.round(calcSubtotal)"></strong></span>
                            <span class="mx-2 text-neutral-300">|</span>
                            <span class="text-sm font-extrabold text-neutral-950">New Total Due: <span x-text="'৳ ' + Math.round(calcTotal)"></span></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="editing = false" class="px-4 py-2.5 border border-neutral-300 text-neutral-700 font-bold uppercase rounded-xs hover:bg-neutral-100 cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit" class="px-5 py-2.5 bg-[#1c1c1c] hover:bg-black text-white font-bold uppercase tracking-wider rounded-xs shadow-xs cursor-pointer">
                                Save Order Items &amp; Totals
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Customer Notes -->
            @if($order->notes)
                <div class="bg-amber-50 border border-amber-200 p-5 rounded-xs text-xs">
                    <span class="font-bold uppercase tracking-wider text-amber-900 block mb-1">Customer Delivery Instructions:</span>
                    <p class="text-amber-800">{{ $order->notes }}</p>
                </div>
            @endif

        </div>

        <!-- Right: Status Update & Customer Info (1 col) -->
        <div class="space-y-6">
            
            <!-- Status Update Box -->
            <div class="bg-white border border-neutral-200 rounded-xs shadow-2xs p-6">
                <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-900 font-sans pb-3 border-b border-neutral-200 mb-4">
                    UPDATE ORDER STATUS
                </h3>

                <form action="{{ route('admin.orders.status', $order->id) }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1">Fulfillment Status</label>
                        <select name="order_status" class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 rounded-xs bg-white focus:outline-none focus:border-black uppercase font-bold">
                            <option value="pending" {{ $order->order_status === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="processing" {{ $order->order_status === 'processing' ? 'selected' : '' }}>Processing</option>
                            <option value="shipped" {{ $order->order_status === 'shipped' ? 'selected' : '' }}>Shipped</option>
                            <option value="delivered" {{ $order->order_status === 'delivered' ? 'selected' : '' }}>Delivered</option>
                            <option value="cancelled" {{ $order->order_status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1">Payment Status</label>
                        <select name="payment_status" class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 rounded-xs bg-white focus:outline-none focus:border-black uppercase font-bold">
                            <option value="pending" {{ $order->payment_status === 'pending' ? 'selected' : '' }}>Pending (Unpaid)</option>
                            <option value="paid" {{ $order->payment_status === 'paid' ? 'selected' : '' }}>Paid</option>
                            <option value="failed" {{ $order->payment_status === 'failed' ? 'selected' : '' }}>Failed</option>
                        </select>
                    </div>

                    <button type="submit" class="w-full py-2.5 bg-[#1c1c1c] text-white text-xs font-bold uppercase tracking-wider hover:bg-black transition rounded-xs">
                        Update Status
                    </button>
                </form>
            </div>

            <!-- Customer Fraud & Courier Risk Checker Box -->
            <div class="bg-white border border-neutral-200 rounded-xs shadow-2xs p-6 space-y-3.5 text-xs"
                 x-data="{
                     report: {{ json_encode($fraudReport) }},
                     checking: false,
                     recheckFraud() {
                         this.checking = true;
                         fetch('{{ route("admin.orders.fraud-check") }}', {
                             method: 'POST',
                             headers: {
                                 'Content-Type': 'application/json',
                                 'Accept': 'application/json',
                                 'X-CSRF-TOKEN': '{{ csrf_token() }}'
                             },
                             body: JSON.stringify({
                                 phone: '{{ $order->customer_phone }}',
                                 fresh: true
                             })
                         })
                         .then(r => r.json())
                         .then(data => {
                             this.checking = false;
                             this.report = data;
                         })
                         .catch(() => {
                             this.checking = false;
                         });
                     }
                 }">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-200">
                    <div class="flex items-center gap-2">
                        <span class="text-sm">🛡️</span>
                        <h3 class="font-bold uppercase tracking-wider text-neutral-900 font-sans">
                            FRAUD CHECKER
                        </h3>
                    </div>
                    <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-xs border"
                          :class="report.risk_badge_class"
                          x-text="report.risk_label"></span>
                </div>

                <p class="text-[11px] text-neutral-600 leading-relaxed" x-text="report.message"></p>

                <!-- Store History Stats -->
                <template x-if="report.local">
                    <div class="grid grid-cols-3 gap-2 text-center bg-neutral-50 p-2.5 border border-neutral-200 rounded-xs">
                        <div>
                            <span class="block text-[9px] font-bold uppercase text-neutral-400">Store Orders</span>
                            <span class="font-extrabold text-sm text-neutral-900" x-text="report.local.total_orders"></span>
                        </div>
                        <div>
                            <span class="block text-[9px] font-bold uppercase text-neutral-400">Delivered</span>
                            <span class="font-extrabold text-sm text-green-700" x-text="report.local.delivered"></span>
                        </div>
                        <div>
                            <span class="block text-[9px] font-bold uppercase text-neutral-400">Cancel/Return</span>
                            <span class="font-extrabold text-sm text-red-600" x-text="report.local.cancelled_or_returned"></span>
                        </div>
                    </div>
                </template>

                <!-- Cross-Courier Breakdown (Pathao, Steadfast & BD Courier) -->
                <template x-if="report.courier_api && report.courier_api.success && report.courier_api.couriers && report.courier_api.couriers.length > 0">
                    <div class="space-y-1.5 pt-1">
                        <div class="flex items-center justify-between text-[10px] font-bold uppercase text-neutral-500">
                            <span>Pathao &amp; Steadfast History</span>
                            <span x-show="report.courier_api.success_ratio !== null" class="text-neutral-900" x-text="report.courier_api.success_ratio + '% Success'"></span>
                        </div>
                        <div class="space-y-1 max-h-36 overflow-y-auto">
                            <template x-for="c in report.courier_api.couriers" :key="c.name">
                                <div class="flex items-center justify-between px-2.5 py-1.5 bg-neutral-50 border border-neutral-200 rounded-xs text-[11px]">
                                    <div>
                                        <span class="font-bold text-neutral-800" x-text="c.name"></span>
                                        <span x-show="c.rating" class="ml-1 px-1 py-0.5 text-[9px] font-bold uppercase bg-neutral-200 text-neutral-700 rounded-xs" x-text="c.rating"></span>
                                    </div>
                                    <span class="font-mono text-neutral-600">
                                        <span class="text-green-700 font-bold" x-text="c.delivered + '✓'"></span> /
                                        <span class="text-red-600 font-bold" x-text="c.cancelled + '✕'"></span>
                                        (<span x-text="c.ratio + '%'"></span>)
                                    </span>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <template x-if="!report.courier_api || !report.courier_api.configured">
                    <p class="text-[10px] text-neutral-400">
                        Checking Moutoshi store history. Connect Pathao or Steadfast API keys in
                        <a href="{{ route('admin.settings.index') }}#fraud-section" class="underline text-neutral-600 hover:text-black">Settings</a>
                        for cross-courier (Pathao / Steadfast / RedX) stats.
                    </p>
                </template>

                <!-- Warning Flags -->
                <template x-if="report.flags && report.flags.length > 0">
                    <ul class="space-y-1 bg-amber-50 border border-amber-200 p-2.5 rounded-xs text-[11px] text-amber-900 list-disc list-inside">
                        <template x-for="(flag, fIdx) in report.flags" :key="fIdx">
                            <li x-text="flag"></li>
                        </template>
                    </ul>
                </template>

                <button type="button" @click="recheckFraud()" :disabled="checking"
                        class="w-full py-2 border border-neutral-300 bg-neutral-50 hover:bg-neutral-100 text-neutral-800 font-bold uppercase tracking-wider rounded-xs transition cursor-pointer flex items-center justify-center gap-1.5">
                    <span x-text="checking ? 'Checking...' : '🔄 Re-check Fraud Score'"></span>
                </button>
            </div>

            <!-- Pathao Courier Dispatch / Tracking Box -->
            <div class="bg-white border-2 {{ $order->isDispatchedToCourier() ? 'border-green-300' : 'border-red-200' }} rounded-xs shadow-2xs p-6 space-y-4 text-xs">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-200">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full {{ $order->isDispatchedToCourier() ? 'bg-green-500' : 'bg-red-600' }}"></span>
                        <h3 class="font-bold uppercase tracking-wider text-neutral-900 font-sans">
                            PATHAO COURIER (পাঠাও)
                        </h3>
                    </div>
                    <span class="text-[10px] uppercase font-bold tracking-wider px-2 py-0.5 rounded-xs {{ \App\Models\Setting::get('pathao_environment') === 'production' ? 'bg-purple-100 text-purple-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ strtoupper(\App\Models\Setting::get('pathao_environment', 'sandbox')) }}
                    </span>
                </div>

                @if($order->isDispatchedToCourier())
                    <!-- Already Dispatched View -->
                    <div class="space-y-3 bg-neutral-50 p-4 border border-neutral-200 rounded-xs">
                        <div>
                            <span class="text-[10px] font-bold text-neutral-400 uppercase tracking-wider block">Consignment ID</span>
                            <div class="flex items-center justify-between mt-1">
                                <span class="font-mono font-extrabold text-neutral-900 text-sm select-all">#{{ $order->consignment_id }}</span>
                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-xs border {{ $order->courier_status_badge_class }}">
                                    {{ $order->courier_status ?? 'Pending' }}
                                </span>
                            </div>
                        </div>

                        @if($order->shipped_at)
                            <div>
                                <span class="text-[10px] font-bold text-neutral-400 uppercase tracking-wider block">Dispatched Date</span>
                                <span class="text-neutral-700 font-medium">{{ $order->shipped_at->format('M d, Y h:i A') }}</span>
                            </div>
                        @endif

                        <div class="pt-2 flex flex-col gap-2">
                            <!-- Track & Refresh Status Button -->
                            <form action="{{ route('admin.orders.track-pathao', $order->id) }}" method="POST">
                                @csrf
                                <button type="submit" 
                                        class="w-full py-2 bg-neutral-800 text-white font-bold uppercase tracking-wider hover:bg-black transition rounded-xs flex items-center justify-center gap-2">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                    Sync Live Status
                                </button>
                            </form>

                            @if($order->pathao_tracking_url)
                                <a href="{{ $order->pathao_tracking_url }}" target="_blank" 
                                   class="w-full py-2 border border-neutral-300 text-center font-bold text-neutral-800 uppercase tracking-wider hover:bg-neutral-100 transition rounded-xs flex items-center justify-center gap-1.5">
                                    <span>Track on Pathao Portal</span>
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- Collapsible API Response -->
                    @if($order->courier_response)
                        <details class="text-[11px] text-neutral-600 bg-white border border-neutral-200 p-3 rounded-xs cursor-pointer">
                            <summary class="font-bold text-neutral-700 uppercase cursor-pointer">Pathao API Response Details</summary>
                            <pre class="mt-2 p-2 bg-neutral-900 text-green-400 overflow-x-auto text-[10px] rounded-xs font-mono">{{ json_encode($order->courier_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                        </details>
                    @endif

                @else
                    <!-- Send to Pathao Form -->
                    @if(!$pathaoConfigured)
                        <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 rounded-xs space-y-2">
                            <p class="font-bold">⚠ Pathao API is not configured yet.</p>
                            <p class="text-[11px] text-amber-800">
                                Please set your Client ID, Secret, Email, and Password in 
                                <a href="{{ route('admin.settings.index') }}#pathao-section" class="underline font-bold text-amber-950">Store Settings</a> 
                                to send orders directly to Pathao.
                            </p>
                        </div>
                    @else
                        <form action="{{ route('admin.orders.send-pathao', $order->id) }}" method="POST" class="space-y-3" id="formSendPathao">
                            @csrf

                            <!-- Store Selector -->
                            @if(!empty($pathaoStores))
                                <div>
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-neutral-600 mb-1">Pickup Store *</label>
                                    <select name="store_id" class="w-full text-xs px-3 py-2 border border-neutral-300 rounded-xs bg-white focus:outline-none focus:border-black font-semibold">
                                        @foreach($pathaoStores as $store)
                                            <option value="{{ $store['store_id'] }}" {{ (\App\Models\Setting::get('pathao_store_id') == $store['store_id']) ? 'selected' : '' }}>
                                                {{ $store['store_name'] }} (ID: {{ $store['store_id'] }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <!-- City & Zone -->
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-neutral-600 mb-1">City *</label>
                                    <select name="recipient_city" id="pathao_city_select" class="w-full text-xs px-2.5 py-2 border border-neutral-300 rounded-xs bg-white focus:outline-none focus:border-black">
                                        @if(!empty($pathaoCities))
                                            @foreach($pathaoCities as $city)
                                                <option value="{{ $city['city_id'] }}" {{ ($city['city_id'] == 1) ? 'selected' : '' }}>
                                                    {{ $city['city_name'] }}
                                                </option>
                                            @endforeach
                                        @else
                                            <option value="1" selected>Dhaka (Default)</option>
                                        @endif
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-neutral-600 mb-1">Zone *</label>
                                    <select name="recipient_zone" id="pathao_zone_select" class="w-full text-xs px-2.5 py-2 border border-neutral-300 rounded-xs bg-white focus:outline-none focus:border-black">
                                        <option value="1">Loading zones...</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Weight & Collection Amount -->
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-neutral-600 mb-1">Weight (KG)</label>
                                    <input type="number" step="0.1" name="item_weight" value="0.5" min="0.5"
                                           class="w-full text-xs px-2.5 py-2 border border-neutral-300 rounded-xs bg-white focus:outline-none focus:border-black">
                                </div>

                                <div>
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-neutral-600 mb-1">Collect ৳ (COD)</label>
                                    <input type="number" step="1" name="amount_to_collect" 
                                           value="{{ $order->payment_status === 'paid' ? 0 : round($order->total) }}"
                                           class="w-full text-xs px-2.5 py-2 border border-neutral-300 rounded-xs bg-white focus:outline-none focus:border-black font-bold">
                                </div>
                            </div>

                            <!-- Special Instructions -->
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-neutral-600 mb-1">Special Instruction</label>
                                <input type="text" name="special_instruction" value="{{ $order->notes ?: 'Handle with care - Moutoshi Handbag' }}"
                                       class="w-full text-xs px-2.5 py-2 border border-neutral-300 rounded-xs bg-white focus:outline-none focus:border-black">
                            </div>

                            <button type="submit" 
                                    class="w-full py-3 bg-red-600 text-white font-bold uppercase tracking-wider hover:bg-red-700 transition rounded-xs flex items-center justify-center gap-2 shadow-xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                                Send to Pathao Courier
                            </button>
                        </form>

                        <script>
                            // Load zones when city changes
                            function loadPathaoZones(cityId) {
                                const zoneSelect = document.getElementById('pathao_zone_select');
                                if (!zoneSelect) return;
                                zoneSelect.innerHTML = '<option value="">Loading zones...</option>';

                                fetch(`{{ route('admin.pathao.zones') }}?city_id=${cityId}`)
                                    .then(r => r.json())
                                    .then(zones => {
                                        zoneSelect.innerHTML = '';
                                        if (Array.isArray(zones) && zones.length > 0) {
                                            zones.forEach(z => {
                                                const opt = document.createElement('option');
                                                opt.value = z.zone_id;
                                                opt.innerText = z.zone_name;
                                                zoneSelect.appendChild(opt);
                                            });
                                        } else {
                                            zoneSelect.innerHTML = '<option value="1">Zone 1 (Default)</option>';
                                        }
                                    })
                                    .catch(() => {
                                        zoneSelect.innerHTML = '<option value="1">Zone 1 (Default)</option>';
                                    });
                            }

                            const citySelect = document.getElementById('pathao_city_select');
                            if (citySelect) {
                                citySelect.addEventListener('change', function() {
                                    loadPathaoZones(this.value);
                                });
                                // Initial load
                                loadPathaoZones(citySelect.value || 1);
                            }
                        </script>
                    @endif
                @endif
            </div>

            <!-- Customer Details Box + Inline Info Editor -->
            <div class="bg-white border border-neutral-200 rounded-xs shadow-2xs p-6 space-y-4 text-xs"
                 x-data="{ editingCustomer: false }">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-200">
                    <h3 class="font-bold uppercase tracking-wider text-neutral-900 font-sans">
                        CUSTOMER DETAILS
                    </h3>
                    <button type="button" @click="editingCustomer = !editingCustomer"
                            class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider border border-neutral-300 hover:border-black rounded-xs transition cursor-pointer"
                            :class="editingCustomer ? 'bg-neutral-900 text-white border-black' : 'bg-white text-neutral-800'">
                        <span x-text="editingCustomer ? 'Cancel' : '✏️ Edit Info'"></span>
                    </button>
                </div>

                <!-- Read Mode -->
                <div x-show="!editingCustomer" class="space-y-4">
                    <div>
                        <span class="text-[10px] font-bold text-neutral-400 uppercase tracking-wider block">Customer Name</span>
                        <p class="font-bold text-neutral-900 text-sm mt-0.5">{{ $order->customer_name }}</p>
                    </div>

                    <div>
                        <span class="text-[10px] font-bold text-neutral-400 uppercase tracking-wider block">Contact Phone</span>
                        <a href="tel:{{ $order->customer_phone }}" class="font-bold text-blue-600 hover:underline">
                            {{ $order->customer_phone }}
                        </a>
                    </div>

                    @if($order->customer_email)
                        <div>
                            <span class="text-[10px] font-bold text-neutral-400 uppercase tracking-wider block">Email</span>
                            <p class="text-neutral-700">{{ $order->customer_email }}</p>
                        </div>
                    @endif

                    <div>
                        <span class="text-[10px] font-bold text-neutral-400 uppercase tracking-wider block">Shipping Address</span>
                        <p class="text-neutral-800 font-medium leading-relaxed mt-0.5">{{ $order->delivery_address }}</p>
                        <span class="inline-block px-2 py-0.5 bg-neutral-100 text-neutral-700 font-bold uppercase text-[10px] rounded-xs mt-1">
                            {{ $order->city_zone === 'inside_dhaka' ? 'Inside Dhaka' : 'Outside Dhaka' }}
                        </span>
                    </div>

                    <div>
                        <span class="text-[10px] font-bold text-neutral-400 uppercase tracking-wider block">Payment Method</span>
                        <p class="font-semibold text-neutral-800 uppercase">{{ str_replace('_', ' ', $order->payment_method) }}</p>
                    </div>
                </div>

                <!-- Edit Customer Form -->
                <form x-show="editingCustomer" x-cloak action="{{ route('admin.orders.update-customer', $order->id) }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-neutral-600 mb-1">Customer Name *</label>
                        <input type="text" name="customer_name" value="{{ old('customer_name', $order->customer_name) }}" required
                               class="w-full text-xs px-3 py-2 border border-neutral-300 rounded-xs focus:outline-none focus:border-black">
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-neutral-600 mb-1">Contact Phone *</label>
                        <input type="text" name="customer_phone" value="{{ old('customer_phone', $order->customer_phone) }}" required
                               class="w-full text-xs px-3 py-2 border border-neutral-300 rounded-xs focus:outline-none focus:border-black">
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-neutral-600 mb-1">Email</label>
                        <input type="email" name="customer_email" value="{{ old('customer_email', $order->customer_email) }}"
                               class="w-full text-xs px-3 py-2 border border-neutral-300 rounded-xs focus:outline-none focus:border-black">
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-neutral-600 mb-1">Shipping Address *</label>
                        <textarea name="delivery_address" rows="3" required
                                  class="w-full text-xs px-3 py-2 border border-neutral-300 rounded-xs focus:outline-none focus:border-black">{{ old('delivery_address', $order->delivery_address) }}</textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-neutral-600 mb-1">Delivery Zone *</label>
                            <select name="city_zone" class="w-full text-xs px-2.5 py-2 border border-neutral-300 rounded-xs bg-white focus:outline-none focus:border-black">
                                <option value="inside_dhaka" {{ $order->city_zone === 'inside_dhaka' ? 'selected' : '' }}>Inside Dhaka</option>
                                <option value="outside_dhaka" {{ $order->city_zone === 'outside_dhaka' ? 'selected' : '' }}>Outside Dhaka</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-neutral-600 mb-1">Payment Method</label>
                            <select name="payment_method" class="w-full text-xs px-2.5 py-2 border border-neutral-300 rounded-xs bg-white focus:outline-none focus:border-black">
                                <option value="cash_on_delivery" {{ $order->payment_method === 'cash_on_delivery' ? 'selected' : '' }}>Cash on Delivery</option>
                                <option value="bkash" {{ $order->payment_method === 'bkash' ? 'selected' : '' }}>bKash</option>
                                <option value="nagad" {{ $order->payment_method === 'nagad' ? 'selected' : '' }}>Nagad</option>
                            </select>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-[11px] text-neutral-700 cursor-pointer pt-1">
                        <input type="checkbox" name="sync_zone_delivery_charge" value="1" class="rounded-xs text-black">
                        <span>Auto-update delivery fee to match zone rate</span>
                    </label>

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-neutral-600 mb-1">Delivery Instructions / Note</label>
                        <textarea name="notes" rows="2"
                                  class="w-full text-xs px-3 py-2 border border-neutral-300 rounded-xs focus:outline-none focus:border-black">{{ old('notes', $order->notes) }}</textarea>
                    </div>

                    <button type="submit" class="w-full py-2.5 bg-[#1c1c1c] hover:bg-black text-white font-bold uppercase tracking-wider rounded-xs transition cursor-pointer">
                        Save Customer Info
                    </button>
                </form>
            </div>

        </div>

    </div>

@endsection
