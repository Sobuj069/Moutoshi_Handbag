@extends('admin.layouts.admin')

@section('title', 'Orders Management')
@section('header_title', 'Customer Orders')

@section('content')

    @php
        $orderActionRows = [];
        foreach ($orders as $orderItem) {
            $orderActionRows[$orderItem->id] = [
                'id' => $orderItem->id,
                'order_number' => $orderItem->order_number,
                'customer_phone' => $orderItem->customer_phone,
                'order_status' => $orderItem->order_status,
                'has_consignment' => (bool) $orderItem->consignment_id,
                'show_url' => route('admin.orders.show', $orderItem->id),
                'invoice_url' => route('admin.orders.invoice', $orderItem->id),
                'block_url' => route('admin.orders.block', $orderItem->id),
                'status_url' => route('admin.orders.status', $orderItem->id),
            ];
        }
    @endphp

    <div x-data="adminOrdersManager()"
         @keydown.escape.window="closeActionMenu()"
         @resize.window="closeActionMenu()">

    <!-- Quick Standalone Phone Fraud Checker Bar -->
    <div class="mb-4 bg-white border border-neutral-200 rounded-xs shadow-2xs p-4 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 text-xs">
            <span class="text-base">🛡️</span>
            <div>
                <span class="font-bold uppercase tracking-wider text-neutral-900 block">Quick Customer Fraud Checker</span>
                <span class="text-[11px] text-neutral-500">Check delivery &amp; cancellation ratio by phone number before confirming COD orders.</span>
            </div>
        </div>
        <form @submit.prevent="runFraudCheck()" class="flex items-center gap-2 w-full sm:w-auto">
            <input type="text" x-model="quickPhone" placeholder="Enter 01XXXXXXXXX..."
                   class="flex-1 sm:w-52 text-xs px-3 py-2 border border-neutral-300 rounded-xs focus:outline-none focus:border-black font-mono">
            <button type="submit" :disabled="checkingFraud || !quickPhone"
                    class="px-4 py-2 bg-[#1c1c1c] hover:bg-black disabled:opacity-50 text-white text-xs font-bold uppercase tracking-wider rounded-xs transition shrink-0 cursor-pointer">
                Check Risk
            </button>
        </form>
    </div>

    <!-- Filters & Search Bar -->
    <div class="mb-5 space-y-3">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
            <!-- Search input -->
            <form method="GET" class="flex-1 max-w-md">
                @if(request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                @if(request('courier'))
                    <input type="hidden" name="courier" value="{{ request('courier') }}">
                @endif
                <div class="relative">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Scan Invoice / Product Barcode, Order ID, Phone..." 
                           class="w-full text-xs pl-9 pr-4 py-2.5 border border-neutral-300 rounded-xs bg-white focus:outline-none focus:border-black transition">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-neutral-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5v14M7 5v14M10 5v14M14 5v14M17 5v14M21 5v14"></path></svg>
                    </div>
                </div>
            </form>

            <!-- Dropdown Filters for Status & Courier -->
            <div class="flex flex-wrap items-center gap-2">
                <!-- Status Filter Dropdown -->
                <form method="GET" class="shrink-0">
                    @if(request('q')) <input type="hidden" name="q" value="{{ request('q') }}"> @endif
                    @if(request('courier')) <input type="hidden" name="courier" value="{{ request('courier') }}"> @endif
                    <select name="status" onchange="this.form.submit()" 
                            class="text-xs px-3 py-2.5 border border-neutral-300 rounded-xs bg-white focus:outline-none focus:border-black cursor-pointer font-medium">
                        <option value="">All Order Statuses</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending Orders</option>
                        <option value="processing" {{ request('status') === 'processing' ? 'selected' : '' }}>Processing Orders</option>
                        <option value="shipped" {{ request('status') === 'shipped' ? 'selected' : '' }}>Shipped Orders</option>
                        <option value="delivered" {{ request('status') === 'delivered' ? 'selected' : '' }}>Delivered Orders</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled Orders</option>
                    </select>
                </form>

                <!-- Courier Filter Dropdown -->
                <form method="GET" class="shrink-0">
                    @if(request('q')) <input type="hidden" name="q" value="{{ request('q') }}"> @endif
                    @if(request('status')) <input type="hidden" name="status" value="{{ request('status') }}"> @endif
                    <select name="courier" onchange="this.form.submit()" 
                            class="text-xs px-3 py-2.5 border border-neutral-300 rounded-xs bg-white focus:outline-none focus:border-black cursor-pointer font-medium">
                        <option value="">All Courier Statuses</option>
                        <option value="pathao" {{ request('courier') === 'pathao' ? 'selected' : '' }}>Pathao Dispatched</option>
                        <option value="unassigned" {{ request('courier') === 'unassigned' ? 'selected' : '' }}>Not Sent Yet</option>
                    </select>
                </form>
            </div>
        </div>

        <!-- Status Filter Tabs -->
        <div class="overflow-x-auto pb-1">
            <div class="flex items-center gap-1.5 text-xs uppercase font-bold tracking-wider whitespace-nowrap min-w-max">
                @php 
                    $currentStatus = request('status'); 
                    $currentCourier = request('courier');
                @endphp
                <a href="{{ route('admin.orders.index') }}" 
                   class="px-3.5 py-1.5 rounded-xs transition border {{ (!$currentStatus && !$currentCourier) ? 'bg-[#1c1c1c] text-white border-black' : 'bg-white text-neutral-600 border-neutral-200 hover:bg-neutral-100' }}">
                    All
                </a>
                <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" 
                   class="px-3.5 py-1.5 rounded-xs transition border {{ $currentStatus === 'pending' ? 'bg-[#1c1c1c] text-white border-black' : 'bg-white text-neutral-600 border-neutral-200 hover:bg-neutral-100' }}">
                    Pending
                </a>
                <a href="{{ route('admin.orders.index', ['status' => 'processing']) }}" 
                   class="px-3.5 py-1.5 rounded-xs transition border {{ $currentStatus === 'processing' ? 'bg-[#1c1c1c] text-white border-black' : 'bg-white text-neutral-600 border-neutral-200 hover:bg-neutral-100' }}">
                    Processing
                </a>
                <a href="{{ route('admin.orders.index', ['status' => 'shipped']) }}" 
                   class="px-3.5 py-1.5 rounded-xs transition border {{ $currentStatus === 'shipped' ? 'bg-[#1c1c1c] text-white border-black' : 'bg-white text-neutral-600 border-neutral-200 hover:bg-neutral-100' }}">
                    Shipped
                </a>
                <a href="{{ route('admin.orders.index', ['status' => 'delivered']) }}" 
                   class="px-3.5 py-1.5 rounded-xs transition border {{ $currentStatus === 'delivered' ? 'bg-[#1c1c1c] text-white border-black' : 'bg-white text-neutral-600 border-neutral-200 hover:bg-neutral-100' }}">
                    Delivered
                </a>
                <a href="{{ route('admin.orders.index', ['status' => 'cancelled']) }}" 
                   class="px-3.5 py-1.5 rounded-xs transition border {{ $currentStatus === 'cancelled' ? 'bg-[#1c1c1c] text-white border-black' : 'bg-white text-neutral-600 border-neutral-200 hover:bg-neutral-100' }}">
                    Cancelled
                </a>
                <span class="text-neutral-300">|</span>
                <a href="{{ route('admin.orders.index', ['courier' => 'pathao']) }}" 
                   class="px-3.5 py-1.5 rounded-xs transition border {{ $currentCourier === 'pathao' ? 'bg-red-700 text-white border-red-700' : 'bg-white text-red-700 border-red-200 hover:bg-red-50' }}">
                    Pathao Dispatched
                </a>
                <a href="{{ route('admin.orders.index', ['courier' => 'unassigned']) }}" 
                   class="px-3.5 py-1.5 rounded-xs transition border {{ $currentCourier === 'unassigned' ? 'bg-neutral-800 text-white border-neutral-800' : 'bg-white text-neutral-600 border-neutral-200 hover:bg-neutral-100' }}">
                    Not Sent Yet
                </a>
            </div>
        </div>
    </div>

    <!-- Bulk WhatsApp Invoice Action Bar -->
    <div x-show="selectedIds.length > 0" x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="mb-4 bg-emerald-950 text-white border border-emerald-800 rounded-xs shadow-md px-4 py-3 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3 text-xs">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-600 text-white font-extrabold rounded-xs">
                <span x-text="selectedIds.length"></span> Selected
            </span>
            <span class="text-emerald-100 font-medium">
                Ready to send Visual Invoice Images (PNG) directly to selected customers on WhatsApp.
            </span>
            <button type="button" @click="clearSelection()"
                    class="text-[11px] underline text-emerald-300 hover:text-white cursor-pointer">
                Clear Selection
            </button>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="openBulkLabels('thermal')"
                    class="px-3.5 py-2 bg-amber-400 hover:bg-amber-300 text-neutral-950 text-xs font-extrabold uppercase tracking-wider rounded-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer shadow-xs">
                <span>🖨️</span>
                <span>Thermal 4×6 (<span x-text="selectedIds.length"></span>)</span>
            </button>
            <button type="button" @click="openBulkLabels('a4')"
                    class="px-3.5 py-2 bg-neutral-100 hover:bg-white text-neutral-900 text-xs font-extrabold uppercase tracking-wider rounded-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer shadow-xs">
                <span>📄</span>
                <span>A4 Labels</span>
            </button>
            <button type="button" @click="openBulkWhatsAppModal()"
                    class="px-4 py-2 bg-emerald-500 hover:bg-emerald-400 text-emerald-950 text-xs font-extrabold uppercase tracking-wider rounded-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer shadow-xs">
                <span>🖼️</span>
                <span>Bulk WhatsApp Invoice Image (<span x-text="selectedIds.length"></span>)</span>
            </button>
            @if($whatsAppApiConfigured)
                <button type="button" @click="openBulkWhatsAppModal(true)"
                        class="px-4 py-2 bg-white hover:bg-neutral-100 text-neutral-900 text-xs font-extrabold uppercase tracking-wider rounded-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer shadow-xs">
                    <span>⚡</span>
                    <span>Auto-Send Image via API</span>
                </button>
            @endif
        </div>
    </div>

    <!-- Orders Table -->
    <div class="bg-white border border-neutral-200/90 rounded-lg shadow-2xs overflow-hidden">
        <div class="px-5 py-3 bg-neutral-50/70 border-b border-neutral-200 flex flex-wrap items-center justify-between gap-2 text-xs text-neutral-500">
            <div class="flex items-center gap-2">
                <span class="text-emerald-700 font-semibold">Tip:</span>
                <span>Select multiple orders using checkboxes to print packing labels or send WhatsApp invoices in bulk.</span>
            </div>
            <button type="button" @click="toggleSelectAll()"
                    class="text-xs font-semibold text-neutral-700 hover:text-black underline cursor-pointer whitespace-nowrap"
                    x-text="allSelected ? 'Deselect All on Page' : 'Select All on Page (' + pageOrderIds.length + ')'">
            </button>
        </div>
        <div class="overflow-x-auto" @scroll="closeActionMenu()">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-neutral-50/80 border-b border-neutral-200 text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        <th class="py-3 pl-4 pr-2 w-10">
                            <input type="checkbox"
                                   :checked="allSelected"
                                   @change="toggleSelectAll()"
                                   aria-label="Select all orders on page"
                                   class="w-4 h-4 accent-emerald-600 rounded-xs cursor-pointer align-middle">
                        </th>
                        <th class="py-3 px-3.5 whitespace-nowrap">Order</th>
                        <th class="py-3 px-3.5 whitespace-nowrap">Customer</th>
                        <th class="py-3 px-3.5 whitespace-nowrap">Zone</th>
                        <th class="py-3 px-3.5 text-right whitespace-nowrap">Total</th>
                        <th class="py-3 px-3.5 whitespace-nowrap">Status</th>
                        <th class="py-3 px-3.5 whitespace-nowrap">Courier (Pathao)</th>
                        <th class="py-3 pl-3.5 pr-5 text-right whitespace-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 text-[13px] text-neutral-700">
                    @forelse($orders as $order)
                        <tr class="transition" :class="isSelected({{ $order->id }}) ? 'bg-emerald-50/60' : 'hover:bg-neutral-50/70'">
                            <td class="py-3.5 pl-4 pr-2">
                                <input type="checkbox"
                                       :checked="isSelected({{ $order->id }})"
                                       @change="toggleOrder({{ $order->id }})"
                                       aria-label="Select order #{{ $order->order_number }}"
                                       class="w-4 h-4 accent-emerald-600 rounded-xs cursor-pointer align-middle">
                            </td>
                            <td class="py-3.5 px-3.5 whitespace-nowrap">
                                <a href="{{ route('admin.orders.show', $order->id) }}"
                                   class="font-mono font-semibold text-neutral-900 hover:underline block">
                                    #{{ $order->order_number }}
                                </a>
                                <span class="text-[11px] text-neutral-400">{{ $order->created_at->format('M d, Y') }}</span>
                            </td>
                            <td class="py-3.5 px-3.5">
                                <div class="font-semibold text-neutral-900 leading-snug">{{ $order->customer_name }}</div>
                                <div class="font-mono text-xs text-neutral-500 whitespace-nowrap">{{ $order->customer_phone }}</div>
                            </td>
                            <td class="py-3.5 px-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 text-[11px] font-medium rounded-sm border {{ $order->city_zone === 'inside_dhaka' ? 'bg-neutral-100 text-neutral-700 border-neutral-200' : 'bg-amber-50/70 text-amber-800 border-amber-200/80' }}">
                                    {{ $order->city_zone === 'inside_dhaka' ? 'Inside Dhaka' : 'Outside Dhaka' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3.5 text-right font-semibold text-neutral-950 tabular-nums whitespace-nowrap">
                                ৳ {{ number_format($order->total, 0) }}
                            </td>
                            <td class="py-3.5 px-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 text-[11px] font-semibold uppercase rounded-full border whitespace-nowrap {{ $order->status_badge_class }}">
                                    {{ $order->order_status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3.5 whitespace-nowrap">
                                @if($order->consignment_id)
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-red-600 shrink-0"></span>
                                            <span class="font-semibold text-neutral-900 font-mono text-xs">{{ $order->consignment_id }}</span>
                                        </div>
                                        <span class="inline-block px-2 py-0.5 text-[10px] font-semibold uppercase rounded-sm border whitespace-nowrap {{ $order->courier_status_badge_class }}">
                                            {{ $order->courier_status ?? 'Pending' }}
                                        </span>
                                    </div>
                                @else
                                    <span class="text-neutral-400 text-xs">Not Dispatched</span>
                                @endif
                            </td>
                            <td class="py-3.5 pl-3.5 pr-5 text-right whitespace-nowrap">
                                <button type="button"
                                        @click.stop="toggleActionMenu({{ $order->id }}, $event)"
                                        class="px-3 py-1.5 bg-neutral-900 hover:bg-black text-white rounded-md text-xs font-semibold inline-flex items-center gap-1.5 shadow-2xs transition cursor-pointer">
                                    <span>Actions</span>
                                    <svg class="w-3.5 h-3.5 transition-transform duration-150"
                                         :class="(actionMenu.open && actionMenu.orderId === {{ $order->id }}) ? 'rotate-180' : ''"
                                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-sm text-neutral-400">No orders found matching the filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div class="px-5 py-4 border-t border-neutral-200">
                {{ $orders->links() }}
            </div>
        @endif
    </div>

    <!-- Floating Fixed-Position Actions Menu (Never Clipped by Table Overflow) -->
    <div x-show="actionMenu.open" x-cloak
         @click="closeActionMenu()"
         class="fixed inset-0 z-40"></div>

    <div x-show="actionMenu.open" x-cloak
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         :style="actionMenu.style"
         class="fixed z-50 w-56 bg-white rounded-lg shadow-2xl border border-neutral-200 py-1.5 text-left divide-y divide-neutral-100 text-xs overflow-y-auto">
        <template x-if="currentActionOrder">
            <div>
                <div class="py-1">
                    <a :href="currentActionOrder.show_url"
                       class="flex items-center gap-2.5 px-3.5 py-2 text-neutral-800 hover:bg-neutral-100 font-semibold transition">
                        <svg class="w-4 h-4 text-neutral-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                        <span>View Order Details</span>
                    </a>

                    <button type="button" @click="const oid = currentActionOrder.id; closeActionMenu(); openSingleWhatsApp(oid)"
                            class="w-full text-left flex items-center gap-2.5 px-3.5 py-2 text-emerald-700 hover:bg-emerald-50 font-semibold transition cursor-pointer">
                        <span class="w-4 text-center">🖼️</span>
                        <span>WhatsApp Invoice Image</span>
                    </button>

                    <button type="button" @click="const oid = currentActionOrder.id; closeActionMenu(); copyAndOpenSingleImage(oid)"
                            class="w-full text-left flex items-center gap-2.5 px-3.5 py-2 text-neutral-700 hover:bg-neutral-100 font-medium transition cursor-pointer">
                        <span class="w-4 text-center">💬</span>
                        <span>Quick Copy Image &amp; WA</span>
                    </button>

                    <button type="button" @click="const ph = currentActionOrder.customer_phone; closeActionMenu(); runFraudCheck(ph)"
                            class="w-full text-left flex items-center gap-2.5 px-3.5 py-2 text-amber-800 hover:bg-amber-50 font-semibold transition cursor-pointer">
                        <span class="w-4 text-center">🛡️</span>
                        <span>Fraud Check</span>
                    </button>

                    <a :href="currentActionOrder.show_url"
                       class="flex items-center gap-2.5 px-3.5 py-2 text-red-700 hover:bg-red-50 font-semibold transition">
                        <svg class="w-4 h-4 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        <span x-text="currentActionOrder.has_consignment ? 'Track Courier Status' : 'Send to Pathao'"></span>
                    </a>

                    <a :href="currentActionOrder.invoice_url" target="_blank"
                       class="flex items-center gap-2.5 px-3.5 py-2 text-neutral-800 hover:bg-neutral-100 font-medium transition">
                        <svg class="w-4 h-4 text-neutral-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                        <span>Print Invoice</span>
                    </a>

                    <form :action="currentActionOrder.block_url" method="POST"
                          @submit="if (!confirm('Block phone ' + currentActionOrder.customer_phone + ' (and IP if recorded) from placing future orders?')) $event.preventDefault()">
                        @csrf
                        <button type="submit"
                                class="w-full text-left flex items-center gap-2.5 px-3.5 py-2 text-red-700 hover:bg-red-50 font-semibold transition cursor-pointer">
                            <span class="w-4 text-center">🚫</span>
                            <span>Block Phone / IP</span>
                        </button>
                    </form>
                </div>

                <div class="py-1 border-t border-neutral-100">
                    <span class="block px-3.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-neutral-400">Quick Update Status</span>
                    <template x-for="st in orderStatusChoices" :key="st.key">
                        <form x-show="currentActionOrder.order_status !== st.key"
                              :action="currentActionOrder.status_url" method="POST" class="block">
                            @csrf
                            <input type="hidden" name="order_status" :value="st.key">
                            <button type="submit"
                                    class="w-full text-left px-3.5 py-1.5 text-xs text-neutral-700 hover:bg-neutral-100 transition flex items-center justify-between cursor-pointer">
                                <span x-text="'Mark as ' + st.label"></span>
                                <span class="text-neutral-400 text-[10px]">→</span>
                            </button>
                        </form>
                    </template>
                </div>
            </div>
        </template>
    </div>

    <!-- Fraud Check Modal -->
    <div x-show="fraudModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-black/60 backdrop-blur-xs" @click="fraudModalOpen = false"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-md bg-white border border-neutral-300 rounded-xs shadow-2xl overflow-hidden text-xs">
                <div class="bg-[#1c1c1c] text-white px-5 py-3.5 flex items-center justify-between">
                    <span class="font-bold uppercase tracking-wider">🛡️ Customer Fraud &amp; Risk Report</span>
                    <button type="button" @click="fraudModalOpen = false" class="text-neutral-300 hover:text-white text-base font-bold cursor-pointer">&times;</button>
                </div>

                <div class="p-5 space-y-4">
                    <div x-show="checkingFraud" class="py-6 text-center text-neutral-600 font-medium animate-pulse">
                        Checking customer order history &amp; courier records...
                    </div>

                    <div x-show="fraudError" class="p-3 bg-red-50 border border-red-200 text-red-700 rounded-xs" x-text="fraudError"></div>

                    <template x-if="!checkingFraud && fraudReport">
                        <div class="space-y-3.5">
                            <div class="flex items-center justify-between">
                                <span class="font-mono font-bold text-sm text-neutral-900" x-text="fraudReport.phone"></span>
                                <span class="px-2.5 py-1 text-[10px] font-bold uppercase rounded-xs border"
                                      :class="fraudReport.risk_badge_class"
                                      x-text="fraudReport.risk_label"></span>
                            </div>

                            <p class="text-neutral-600" x-text="fraudReport.message"></p>

                            <template x-if="fraudReport.local">
                                <div class="grid grid-cols-3 gap-2 text-center bg-neutral-50 p-3 border border-neutral-200 rounded-xs">
                                    <div>
                                        <span class="block text-[9px] font-bold uppercase text-neutral-400">Store Orders</span>
                                        <span class="font-extrabold text-sm text-neutral-900" x-text="fraudReport.local.total_orders"></span>
                                    </div>
                                    <div>
                                        <span class="block text-[9px] font-bold uppercase text-neutral-400">Delivered</span>
                                        <span class="font-extrabold text-sm text-green-700" x-text="fraudReport.local.delivered"></span>
                                    </div>
                                    <div>
                                        <span class="block text-[9px] font-bold uppercase text-neutral-400">Cancel/Return</span>
                                        <span class="font-extrabold text-sm text-red-600" x-text="fraudReport.local.cancelled_or_returned"></span>
                                    </div>
                                </div>
                            </template>

                            <template x-if="fraudReport.courier_api && fraudReport.courier_api.success && fraudReport.courier_api.couriers && fraudReport.courier_api.couriers.length > 0">
                                <div class="space-y-1.5">
                                    <span class="block text-[10px] font-bold uppercase text-neutral-500">Pathao, Steadfast &amp; Courier Stats</span>
                                    <div class="space-y-1 max-h-40 overflow-y-auto">
                                        <template x-for="c in fraudReport.courier_api.couriers" :key="c.name">
                                            <div class="flex items-center justify-between px-3 py-1.5 bg-neutral-50 border border-neutral-200 rounded-xs">
                                                <div>
                                                    <span class="font-bold text-neutral-800" x-text="c.name"></span>
                                                    <span x-show="c.rating" class="ml-1.5 px-1.5 py-0.5 text-[9px] font-bold uppercase bg-neutral-200 text-neutral-700 rounded-xs" x-text="c.rating"></span>
                                                </div>
                                                <span class="font-mono">
                                                    <span class="text-green-700 font-bold" x-text="c.delivered + '✓'"></span> /
                                                    <span class="text-red-600 font-bold" x-text="c.cancelled + '✕'"></span>
                                                    (<span x-text="c.ratio + '%'"></span>)
                                                </span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <template x-if="!fraudReport.courier_api || !fraudReport.courier_api.configured">
                                <p class="text-[11px] text-neutral-500">
                                    Checking Moutoshi store history. Connect <strong>Pathao</strong> &amp; <strong>Steadfast</strong> APIs in
                                    <a href="{{ route('admin.settings.index') }}#fraud-section" class="underline font-semibold text-neutral-800">Admin → Settings</a> for courier-wide stats.
                                </p>
                            </template>

                            <template x-if="fraudReport.flags && fraudReport.flags.length > 0">
                                <ul class="space-y-1 bg-amber-50 border border-amber-200 p-3 rounded-xs text-[11px] text-amber-900 list-disc list-inside">
                                    <template x-for="(flag, i) in fraudReport.flags" :key="i">
                                        <li x-text="flag"></li>
                                    </template>
                                </ul>
                            </template>
                        </div>
                    </template>
                </div>

                <div class="bg-neutral-50 px-5 py-3 border-t border-neutral-200 flex justify-end">
                    <button type="button" @click="fraudModalOpen = false" class="px-4 py-2 bg-[#1c1c1c] text-white font-bold uppercase tracking-wider rounded-xs cursor-pointer">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bulk WhatsApp Visual Invoice Image Sender Modal -->
    <div x-show="waModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-black/65 backdrop-blur-xs" @click="waModalOpen = false"></div>
        <div class="flex min-h-full items-center justify-center p-3 sm:p-5">
            <div class="relative w-full max-w-4xl bg-white border border-neutral-300 rounded-xs shadow-2xl overflow-hidden text-xs">
                <!-- Modal Header -->
                <div class="bg-[#1c1c1c] text-white px-5 py-3.5 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="text-base">🖼️</span>
                        <div>
                            <span class="font-bold uppercase tracking-wider block">Bulk WhatsApp Invoice Sender</span>
                            <span class="text-[11px] text-neutral-300">Send the exact Visual Invoice Image (PNG) directly to WhatsApp — no text wall</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="px-2.5 py-1 bg-emerald-600 text-white text-[11px] font-bold rounded-xs">
                            Sent: <span x-text="waSentCount"></span> / <span x-text="waQueue.length"></span>
                        </span>
                        <button type="button" @click="waModalOpen = false" class="text-neutral-300 hover:text-white text-xl font-bold leading-none cursor-pointer">&times;</button>
                    </div>
                </div>

                <!-- Action Toolbar -->
                <div class="bg-emerald-50 border-b border-emerald-200 px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-[11px] text-emerald-950 leading-relaxed">
                        <template x-if="!waApiConfigured">
                            <span>
                                <strong>100% Free Image Mode:</strong> Click <strong>"Next: Copy Image &amp; Open WA →"</strong> — Invoice ছবিটি কপি হয়ে কাস্টমারের WhatsApp চ্যাট ওপেন হবে (কোনো টেক্সট ছাড়াই)। শুধু <kbd class="px-1.5 py-0.5 bg-white border border-emerald-300 rounded-xs font-mono font-bold">Ctrl + V</kbd> → <kbd class="px-1.5 py-0.5 bg-white border border-emerald-300 rounded-xs font-mono font-bold">Enter</kbd> চাপলেই ইনভয়েস চলে যাবে!
                            </span>
                        </template>
                        <template x-if="waApiConfigured">
                            <span>
                                <strong>WhatsApp API Connected:</strong> Click <strong>"⚡ Auto-Send Image via API"</strong> to deliver the exact Visual Invoice PNG automatically to all selected numbers — zero text wall!
                            </span>
                        </template>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button"
                                @click="sendNextPending()"
                                :disabled="waPendingCount === 0"
                                class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-40 text-white font-bold uppercase tracking-wider rounded-xs transition cursor-pointer inline-flex items-center gap-1.5">
                            <span>🖼️ Next: Copy Image &amp; Open WA</span>
                            <span x-show="waPendingCount > 0">(<span x-text="waPendingCount"></span>) →</span>
                        </button>
                        <template x-if="waApiConfigured">
                            <button type="button"
                                    @click="sendAllViaApi()"
                                    :disabled="waApiSending || waPendingCount === 0"
                                    class="px-3.5 py-2 bg-[#1c1c1c] hover:bg-black disabled:opacity-40 text-white font-bold uppercase tracking-wider rounded-xs transition cursor-pointer">
                                <span x-text="waApiSending ? 'Sending Images via API...' : '⚡ Auto-Send Image via API'"></span>
                            </button>
                        </template>
                        <button type="button"
                                @click="resetWaQueueStatus()"
                                x-show="waSentCount > 0"
                                class="px-2.5 py-2 bg-white border border-neutral-300 hover:border-black text-neutral-700 font-bold uppercase rounded-xs transition cursor-pointer">
                            Reset
                        </button>
                    </div>
                </div>

                <!-- API Summary Banner -->
                <div x-show="waApiSummary" x-cloak class="px-5 py-2.5 text-xs font-semibold border-b"
                     :class="waApiSummaryType === 'error' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-100 border-emerald-200 text-emerald-900'"
                     x-text="waApiSummary"></div>

                <!-- Scrollable Queue List -->
                <div class="p-4 sm:p-5 space-y-3 max-h-[62vh] overflow-y-auto bg-neutral-50/60">
                    <template x-for="(item, idx) in waQueue" :key="item.id">
                        <div class="bg-white border rounded-xs p-3.5 shadow-2xs transition"
                             :class="item.sent ? 'border-emerald-300 bg-emerald-50/30' : 'border-neutral-200'">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="space-y-0.5 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono font-extrabold text-neutral-900" x-text="'#' + item.order_number"></span>
                                        <span class="font-bold text-neutral-800" x-text="item.customer_name"></span>
                                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-xs border"
                                              :class="item.sent ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : (item.apiError ? 'bg-red-100 text-red-700 border-red-300' : 'bg-amber-50 text-amber-800 border-amber-200')"
                                              x-text="item.sent ? '✓ Sent' : (item.apiError ? '✕ API Failed' : 'Pending')"></span>
                                    </div>
                                    <div class="text-[11px] text-neutral-500 flex flex-wrap items-center gap-x-3 gap-y-0.5">
                                        <span>📞 <span class="font-mono text-neutral-700" x-text="item.customer_phone"></span></span>
                                        <span>💰 <strong class="text-neutral-900" x-text="item.total_formatted"></strong></span>
                                        <span>📦 <span x-text="item.items_count + ' item(s)'"></span></span>
                                        <span>📌 <span x-text="item.order_status"></span></span>
                                    </div>
                                    <div x-show="item.apiStatus" class="text-[11px] mt-1"
                                         :class="item.apiError ? 'text-red-600' : 'text-emerald-700'"
                                         x-text="item.apiStatus"></div>
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                    <button type="button" @click="item.expanded = !item.expanded"
                                            class="px-2.5 py-1.5 border border-neutral-300 hover:border-black bg-white text-neutral-800 font-bold rounded-xs transition cursor-pointer">
                                        <span x-text="item.expanded ? 'Hide Preview' : '👁 Preview Invoice'"></span>
                                    </button>
                                    <button type="button" @click="copyQueueItemImage(item)"
                                            class="px-2.5 py-1.5 border border-neutral-300 hover:border-black bg-white text-neutral-800 font-bold rounded-xs transition cursor-pointer">
                                        <span x-text="item.copied ? '✓ Image Copied!' : '📋 Copy Image'"></span>
                                    </button>
                                    <a :href="item.invoice_download_url"
                                       class="px-2.5 py-1.5 border border-neutral-300 hover:border-black bg-white text-neutral-800 font-bold rounded-xs transition inline-flex items-center gap-1">
                                        <span>⬇️ PNG</span>
                                    </a>
                                    <button type="button" @click="copyImageAndOpenWhatsApp(item)"
                                            :disabled="!item.wa_phone || item.busy"
                                            class="px-3 py-1.5 font-bold rounded-xs transition cursor-pointer inline-flex items-center gap-1"
                                            :class="item.sent ? 'bg-emerald-100 hover:bg-emerald-200 text-emerald-900 border border-emerald-300' : 'bg-emerald-600 hover:bg-emerald-700 text-white'">
                                        <span>💬</span>
                                        <span x-text="item.busy ? 'Copying...' : (item.sent ? 'Copy & Open Again' : 'Copy Image & Open WA')"></span>
                                    </button>
                                </div>
                            </div>

                            <!-- Collapsible Visual Invoice Image Preview -->
                            <div x-show="item.expanded" x-cloak class="mt-3 pt-3 border-t border-neutral-200">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">
                                        Exact Invoice PNG that goes to WhatsApp
                                    </span>
                                    <a :href="item.invoice_html_url" target="_blank" class="text-[11px] font-bold text-neutral-700 underline hover:text-black">
                                        Open Print View ↗
                                    </a>
                                </div>
                                <div class="border border-neutral-200 bg-neutral-100 p-2 rounded-xs flex justify-center">
                                    <img :src="item.invoice_image_url"
                                         :alt="'Invoice #' + item.order_number"
                                         loading="lazy"
                                         class="w-full max-w-2xl h-auto bg-white shadow-sm border border-neutral-200">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Modal Footer -->
                <div class="bg-neutral-50 px-5 py-3 border-t border-neutral-200 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-[11px] text-neutral-500">
                        Tip: WhatsApp চ্যাট ওপেন হলেই শুধু <strong>Ctrl + V</strong> দিয়ে <strong>Enter</strong> চাপুন — সরাসরি Invoice ছবিটি চলে যাবে!
                    </span>
                    <button type="button" @click="waModalOpen = false"
                            class="px-4 py-2 bg-[#1c1c1c] hover:bg-black text-white font-bold uppercase tracking-wider rounded-xs cursor-pointer">
                        Done
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Floating Copy Toast -->
    <div x-show="toastMessage" x-cloak
         x-transition
         class="fixed bottom-5 right-5 z-50 bg-[#1c1c1c] text-white text-xs font-bold px-4 py-2.5 rounded-xs shadow-xl border border-neutral-700">
        <span x-text="toastMessage"></span>
    </div>

    </div>

    <script>
        function adminOrdersManager() {
            const pageOrderIds = @json($orders->pluck('id')->values());
            const orderWhatsAppMap = @json($orderWhatsAppData);
            const orderActionRows = @json($orderActionRows);
            const whatsAppApiConfigured = @json((bool) $whatsAppApiConfigured);
            const pngBlobCache = {};

            return {
                pageOrderIds,
                orderWhatsAppMap,
                orderActionRows,
                waApiConfigured: whatsAppApiConfigured,
                selectedIds: [],
                actionMenu: {
                    open: false,
                    orderId: null,
                    style: '',
                },
                orderStatusChoices: [
                    { key: 'pending', label: 'Pending' },
                    { key: 'processing', label: 'Processing' },
                    { key: 'shipped', label: 'Shipped' },
                    { key: 'delivered', label: 'Delivered' },
                    { key: 'cancelled', label: 'Cancelled' },
                ],

                get currentActionOrder() {
                    if (!this.actionMenu.orderId) return null;
                    return this.orderActionRows[this.actionMenu.orderId] || this.orderActionRows[String(this.actionMenu.orderId)] || null;
                },

                toggleActionMenu(orderId, event) {
                    if (this.actionMenu.open && this.actionMenu.orderId === orderId) {
                        this.closeActionMenu();
                        return;
                    }
                    const rect = event.currentTarget.getBoundingClientRect();
                    const menuWidth = 224;
                    const left = Math.max(12, Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 12));
                    const spaceBelow = window.innerHeight - rect.bottom - 14;
                    const spaceAbove = rect.top - 14;
                    let style = '';

                    if (spaceBelow >= 300 || spaceBelow >= spaceAbove) {
                        const top = rect.bottom + 6;
                        const maxHeight = Math.min(460, Math.max(180, spaceBelow));
                        style = `top: ${top}px; left: ${left}px; max-height: ${maxHeight}px;`;
                    } else {
                        const bottom = window.innerHeight - rect.top + 6;
                        const maxHeight = Math.min(460, Math.max(180, spaceAbove));
                        style = `bottom: ${bottom}px; left: ${left}px; max-height: ${maxHeight}px;`;
                    }

                    this.actionMenu = { open: true, orderId, style };
                },

                closeActionMenu() {
                    this.actionMenu.open = false;
                    this.actionMenu.orderId = null;
                },

                // Fraud check state
                quickPhone: '',
                checkingFraud: false,
                fraudModalOpen: false,
                fraudReport: null,
                fraudError: '',

                // Bulk WhatsApp modal state
                waModalOpen: false,
                waQueue: [],
                waApiSending: false,
                waApiSummary: '',
                waApiSummaryType: 'success',
                toastMessage: '',
                toastTimer: null,

                get allSelected() {
                    return this.pageOrderIds.length > 0
                        && this.pageOrderIds.every(id => this.selectedIds.includes(id));
                },

                get waSentCount() {
                    return this.waQueue.filter(i => i.sent).length;
                },

                get waPendingCount() {
                    return this.waQueue.filter(i => !i.sent).length;
                },

                isSelected(id) {
                    return this.selectedIds.includes(id);
                },

                toggleOrder(id) {
                    if (this.isSelected(id)) {
                        this.selectedIds = this.selectedIds.filter(x => x !== id);
                    } else {
                        this.selectedIds = [...this.selectedIds, id];
                    }
                },

                toggleSelectAll() {
                    if (this.allSelected) {
                        this.selectedIds = [];
                    } else {
                        this.selectedIds = [...this.pageOrderIds];
                    }
                },

                clearSelection() {
                    this.selectedIds = [];
                },

                openBulkLabels(layout = 'thermal') {
                    if (this.selectedIds.length === 0) return;
                    const ordered = this.pageOrderIds.filter(id => this.selectedIds.includes(id));
                    const url = '{{ route("admin.orders.bulk-labels") }}' + '?ids=' + ordered.join(',') + '&layout=' + encodeURIComponent(layout);
                    window.open(url, '_blank', 'noopener,noreferrer');
                },

                showToast(msg) {
                    this.toastMessage = msg;
                    if (this.toastTimer) clearTimeout(this.toastTimer);
                    this.toastTimer = setTimeout(() => {
                        this.toastMessage = '';
                    }, 3400);
                },

                async fetchInvoiceBlob(item) {
                    if (pngBlobCache[item.id]) {
                        return pngBlobCache[item.id];
                    }
                    const res = await fetch(item.invoice_image_url, { credentials: 'same-origin' });
                    if (!res.ok) {
                        throw new Error('Could not render invoice image');
                    }
                    const blob = await res.blob();
                    pngBlobCache[item.id] = blob;
                    return blob;
                },

                prefetchQueueBlobs(items) {
                    items.forEach(item => {
                        if (!pngBlobCache[item.id]) {
                            this.fetchInvoiceBlob(item).catch(() => {});
                        }
                    });
                },

                buildQueueItem(id, expandFirst = false) {
                    const data = this.orderWhatsAppMap[id] || this.orderWhatsAppMap[String(id)];
                    if (!data) return null;
                    return {
                        ...data,
                        sent: false,
                        copied: false,
                        busy: false,
                        expanded: expandFirst,
                        apiStatus: '',
                        apiError: false,
                    };
                },

                openBulkWhatsAppModal(autoSendApi = false) {
                    if (this.selectedIds.length === 0) return;
                    const ordered = this.pageOrderIds.filter(id => this.selectedIds.includes(id));
                    this.waQueue = ordered
                        .map((id, idx) => this.buildQueueItem(id, idx === 0))
                        .filter(Boolean);
                    this.waApiSummary = '';
                    this.waModalOpen = true;
                    this.prefetchQueueBlobs(this.waQueue);

                    if (autoSendApi && this.waApiConfigured) {
                        this.sendAllViaApi();
                    }
                },

                openSingleWhatsApp(id) {
                    const item = this.buildQueueItem(id, true);
                    if (!item) return;
                    this.waQueue = [item];
                    this.waApiSummary = '';
                    this.waModalOpen = true;
                    this.prefetchQueueBlobs(this.waQueue);
                },

                async copyBlobToClipboard(blob) {
                    if (navigator.clipboard && typeof ClipboardItem !== 'undefined' && window.isSecureContext) {
                        await navigator.clipboard.write([
                            new ClipboardItem({ 'image/png': blob })
                        ]);
                        return true;
                    }
                    return false;
                },

                async copyQueueItemImage(item) {
                    try {
                        item.busy = true;
                        const blob = await this.fetchInvoiceBlob(item);
                        const ok = await this.copyBlobToClipboard(blob);
                        item.busy = false;
                        if (ok) {
                            item.copied = true;
                            setTimeout(() => { item.copied = false; }, 2200);
                            this.showToast('✓ Invoice #' + item.order_number + ' image copied! Paste (Ctrl+V) in WhatsApp.');
                        } else {
                            window.location.href = item.invoice_download_url;
                            this.showToast('⬇️ Invoice PNG downloaded (browser blocked clipboard image copy).');
                        }
                    } catch (e) {
                        item.busy = false;
                        this.showToast('Could not copy image: ' + e.message);
                    }
                },

                async copyImageAndOpenWhatsApp(item) {
                    if (!item.wa_chat_url) return;
                    try {
                        item.busy = true;
                        const blob = await this.fetchInvoiceBlob(item);

                        // On mobile devices that support native file sharing, offer direct file share
                        const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
                        if (isMobile && navigator.canShare) {
                            const file = new File([blob], `Invoice-${item.order_number}.png`, { type: 'image/png' });
                            if (navigator.canShare({ files: [file] })) {
                                item.busy = false;
                                try {
                                    await navigator.share({ files: [file] });
                                    item.sent = true;
                                    return;
                                } catch (shareErr) {
                                    if (shareErr && shareErr.name === 'AbortError') return;
                                }
                            }
                        }

                        const copied = await this.copyBlobToClipboard(blob).catch(() => false);
                        item.busy = false;

                        window.open(item.wa_chat_url, '_blank', 'noopener,noreferrer');
                        item.sent = true;
                        item.apiError = false;

                        if (copied) {
                            item.copied = true;
                            setTimeout(() => { item.copied = false; }, 2500);
                            this.showToast('✓ Invoice #' + item.order_number + ' copied! Press Ctrl+V → Enter in WhatsApp.');
                        } else {
                            const a = document.createElement('a');
                            a.href = item.invoice_download_url;
                            a.download = `Invoice-${item.order_number}.png`;
                            a.click();
                            this.showToast('⬇️ PNG downloaded & WhatsApp opened — attach Invoice-' + item.order_number + '.png');
                        }
                    } catch (e) {
                        item.busy = false;
                        window.open(item.wa_chat_url, '_blank', 'noopener,noreferrer');
                        this.showToast('Opened WhatsApp — download PNG to attach.');
                    }
                },

                copyAndOpenSingleImage(id) {
                    const item = this.buildQueueItem(id, false);
                    if (!item) return;
                    this.copyImageAndOpenWhatsApp(item);
                },

                sendNextPending() {
                    const next = this.waQueue.find(i => !i.sent && i.wa_chat_url);
                    if (!next) return;
                    this.copyImageAndOpenWhatsApp(next);
                },

                resetWaQueueStatus() {
                    this.waQueue.forEach(item => {
                        item.sent = false;
                        item.apiStatus = '';
                        item.apiError = false;
                    });
                    this.waApiSummary = '';
                },

                sendAllViaApi() {
                    const pending = this.waQueue.filter(i => !i.sent);
                    if (pending.length === 0) return;

                    this.waApiSending = true;
                    this.waApiSummary = '';

                    fetch('{{ route("admin.orders.bulk-whatsapp") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            order_ids: pending.map(i => i.id),
                            send_via_api: true
                        })
                    })
                    .then(r => r.json())
                    .then(data => {
                        this.waApiSending = false;
                        if (data.mode === 'api' && Array.isArray(data.results)) {
                            data.results.forEach(res => {
                                const target = this.waQueue.find(q => Number(q.id) === Number(res.id));
                                if (target) {
                                    target.sent = Boolean(res.sent);
                                    target.apiError = !res.sent;
                                    target.apiStatus = res.status_message || '';
                                }
                            });
                            this.waApiSummaryType = (data.failed_count || 0) > 0 && (data.sent_count || 0) === 0 ? 'error' : 'success';
                            this.waApiSummary = `API Image Dispatch Complete: ${data.sent_count || 0} sent, ${data.failed_count || 0} failed.`;
                        } else {
                            this.waApiSummaryType = 'error';
                            this.waApiSummary = 'WhatsApp API is not configured. Use "Next: Copy Image & Open WA" to send via WhatsApp Web/App.';
                        }
                    })
                    .catch(err => {
                        this.waApiSending = false;
                        this.waApiSummaryType = 'error';
                        this.waApiSummary = 'Bulk WhatsApp request failed: ' + err.message;
                    });
                },

                runFraudCheck(phone) {
                    const targetPhone = (phone || this.quickPhone || '').trim();
                    if (!targetPhone) return;
                    this.checkingFraud = true;
                    this.fraudError = '';
                    this.fraudReport = null;
                    this.fraudModalOpen = true;

                    fetch('{{ route("admin.orders.fraud-check") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ phone: targetPhone, fresh: true })
                    })
                    .then(r => r.json())
                    .then(data => {
                        this.checkingFraud = false;
                        this.fraudReport = data;
                    })
                    .catch(err => {
                        this.checkingFraud = false;
                        this.fraudError = 'Failed to check fraud status: ' + err.message;
                    });
                }
            };
        }
    </script>

@endsection
