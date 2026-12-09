@extends('admin.layouts.admin')

@section('title', 'Coupons & Promo Codes')
@section('header_title', 'Coupons & Promo Codes')

@section('content')
    <div x-data="couponsManager()" @keydown.escape.window="createOpen = false" class="space-y-5">

        <!-- Full-Width Coupons Table Card -->
        <div class="bg-white border border-neutral-200/90 rounded-lg shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-neutral-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-neutral-900">
                        Promo Codes
                        <span class="ml-1.5 px-2 py-0.5 text-xs font-medium bg-neutral-100 text-neutral-600 rounded-full tabular-nums">{{ $coupons->total() }}</span>
                    </h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Manage discount codes applied by customers at checkout.</p>
                </div>

                <button type="button"
                        @click="createOpen = true"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-neutral-900 hover:bg-black rounded-md transition cursor-pointer whitespace-nowrap">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                    </svg>
                    New Coupon
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-neutral-50/80 border-b border-neutral-200 text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                            <th class="py-3 px-5">Code</th>
                            <th class="py-3 px-4">Discount</th>
                            <th class="py-3 px-4">Min Order</th>
                            <th class="py-3 px-4">Redemptions</th>
                            <th class="py-3 px-4">Expires</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 text-[13px] text-neutral-700">
                        @forelse($coupons as $coupon)
                            <tr class="hover:bg-neutral-50/70 transition">
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <span class="font-mono font-semibold text-neutral-900 bg-neutral-100 px-2 py-1 rounded-sm border border-neutral-200/70">{{ $coupon->code }}</span>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="font-semibold text-emerald-700">{{ $coupon->discount_label }}</span>
                                    @if($coupon->max_discount)
                                        <span class="text-xs text-neutral-400 ml-1">(max ৳{{ number_format((float) $coupon->max_discount, 0) }})</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 tabular-nums whitespace-nowrap">
                                    {{ (float) $coupon->min_order_amount > 0 ? '৳' . number_format((float) $coupon->min_order_amount, 0) : 'No minimum' }}
                                </td>
                                <td class="py-3.5 px-4 font-mono text-xs tabular-nums whitespace-nowrap">
                                    {{ $coupon->used_count }}{{ $coupon->usage_limit ? ' / ' . $coupon->usage_limit : ' / ∞' }}
                                </td>
                                <td class="py-3.5 px-4 text-xs text-neutral-500 whitespace-nowrap">
                                    {{ $coupon->expires_at ? $coupon->expires_at->format('M d, Y') : 'Never' }}
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    @if(! $coupon->is_active)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-neutral-100 text-neutral-600 border border-neutral-200 whitespace-nowrap">
                                            <span class="w-1.5 h-1.5 rounded-full bg-neutral-400"></span>
                                            Disabled
                                        </span>
                                    @elseif($coupon->isExpired())
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-red-50 text-red-700 border border-red-200 whitespace-nowrap">
                                            <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                            Expired
                                        </span>
                                    @elseif($coupon->isUsageExhausted())
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200 whitespace-nowrap">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            Limit Reached
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Active
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <form action="{{ route('admin.coupons.toggle', $coupon->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 text-xs font-medium text-neutral-700 bg-white border border-neutral-200 rounded-md hover:border-neutral-900 hover:text-neutral-900 transition cursor-pointer">
                                                {{ $coupon->is_active ? 'Disable' : 'Enable' }}
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.coupons.destroy', $coupon->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete coupon {{ $coupon->code }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 text-xs font-medium text-red-600 bg-white border border-neutral-200 rounded-md hover:bg-red-50 hover:border-red-200 transition cursor-pointer">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-sm text-neutral-400">
                                    No coupons yet. Click <strong>New Coupon</strong> to create promo codes like <code class="font-mono text-neutral-600">EID10</code> or <code class="font-mono text-neutral-600">FREEDELIVERY</code>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($coupons->hasPages())
                <div class="px-5 py-3.5 border-t border-neutral-200">
                    {{ $coupons->links() }}
                </div>
            @endif
        </div>

        <!-- Create Coupon Modal -->
        <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div @click.away="createOpen = false" class="bg-white w-full max-w-md rounded-lg shadow-2xl border border-neutral-200 max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-neutral-200 flex items-center justify-between sticky top-0 bg-white z-10">
                    <div>
                        <h3 class="text-sm font-semibold text-neutral-900">Create Promo Code</h3>
                        <p class="text-xs text-neutral-500 mt-0.5">Set a fixed, percentage, or free delivery offer.</p>
                    </div>
                    <button type="button" @click="createOpen = false" class="text-neutral-400 hover:text-neutral-900 p-1 cursor-pointer" aria-label="Close">✕</button>
                </div>

                <form action="{{ route('admin.coupons.store') }}" method="POST" class="p-6 space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-medium text-neutral-700 mb-1.5">Coupon Code <span class="text-red-500">*</span></label>
                        <input type="text" name="code" required value="{{ old('code') }}"
                               placeholder="EID10, MOUTOSHI100, FREEDELIVERY"
                               class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md font-mono uppercase focus:outline-none focus:border-neutral-900">
                        @error('code') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-neutral-700 mb-1.5">Discount Type <span class="text-red-500">*</span></label>
                        <select name="type" x-model="type"
                                class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md bg-white focus:outline-none focus:border-neutral-900">
                            <option value="fixed">Fixed Amount Off (৳)</option>
                            <option value="percent">Percentage Off (%)</option>
                            <option value="free_delivery">Free Delivery</option>
                        </select>
                    </div>

                    <div x-show="type !== 'free_delivery'">
                        <label class="block text-xs font-medium text-neutral-700 mb-1.5">
                            <span x-text="type === 'percent' ? 'Discount Percent (%)' : 'Discount Amount (৳)'"></span> <span class="text-red-500">*</span>
                        </label>
                        <input type="number" step="0.01" min="0" name="value" value="{{ old('value') }}"
                               :placeholder="type === 'percent' ? 'e.g. 10' : 'e.g. 100'"
                               class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">
                    </div>

                    <div x-show="type === 'percent'" x-cloak>
                        <label class="block text-xs font-medium text-neutral-700 mb-1.5">Max Discount Cap (৳) <span class="text-neutral-400 font-normal">(optional)</span></label>
                        <input type="number" step="0.01" min="0" name="max_discount" value="{{ old('max_discount') }}"
                               placeholder="e.g. 300"
                               class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">Min Order (৳)</label>
                            <input type="number" step="1" min="0" name="min_order_amount" value="{{ old('min_order_amount', 0) }}"
                                   placeholder="0"
                                   class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">Usage Limit</label>
                            <input type="number" step="1" min="1" name="usage_limit" value="{{ old('usage_limit') }}"
                                   placeholder="Unlimited"
                                   class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-neutral-700 mb-1.5">Expiry Date <span class="text-neutral-400 font-normal">(optional)</span></label>
                        <input type="datetime-local" name="expires_at" value="{{ old('expires_at') }}"
                               class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">
                    </div>

                    <div class="pt-4 border-t border-neutral-200 flex items-center justify-end gap-2">
                        <button type="button" @click="createOpen = false" class="px-4 py-2 text-xs font-medium text-neutral-700 border border-neutral-300 rounded-md hover:bg-neutral-50 cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 text-xs font-semibold text-white bg-neutral-900 hover:bg-black rounded-md cursor-pointer">Create Coupon</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection

@push('scripts')
<script>
function couponsManager() {
    return {
        createOpen: {{ $errors->any() ? 'true' : 'false' }},
        type: '{{ old('type', 'fixed') }}'
    };
}
</script>
@endpush
