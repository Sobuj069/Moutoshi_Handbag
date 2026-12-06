@extends('admin.layouts.admin')

@section('title', 'Coupons & Promo Codes')
@section('header_title', 'Coupons & Promo Codes')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Create New Coupon -->
        <div class="bg-white border border-neutral-200 rounded-xs shadow-2xs p-6 h-fit"
             x-data="{ type: '{{ old('type', 'fixed') }}' }">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-neutral-900 pb-3 border-b border-neutral-200 mb-4">
                🎟️ Create Promo / Coupon Code
            </h2>

            <form action="{{ route('admin.coupons.store') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold uppercase tracking-wider text-neutral-700 mb-1">Coupon Code *</label>
                    <input type="text" name="code" required value="{{ old('code') }}"
                           placeholder="e.g. EID10, MOUTOSHI100, FREEDELIVERY"
                           class="w-full px-3 py-2 border border-neutral-300 rounded-xs font-mono uppercase focus:outline-none focus:border-black">
                    @error('code') <p class="text-red-600 text-[11px] mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-bold uppercase tracking-wider text-neutral-700 mb-1">Discount Type *</label>
                    <select name="type" x-model="type"
                            class="w-full px-3 py-2 border border-neutral-300 rounded-xs bg-white focus:outline-none focus:border-black">
                        <option value="fixed">Fixed Taka Off (৳)</option>
                        <option value="percent">Percentage Off (%)</option>
                        <option value="free_delivery">Free Delivery</option>
                    </select>
                </div>

                <div x-show="type !== 'free_delivery'">
                    <label class="block font-bold uppercase tracking-wider text-neutral-700 mb-1">
                        <span x-text="type === 'percent' ? 'Discount Percent (%) *' : 'Discount Amount (৳) *'"></span>
                    </label>
                    <input type="number" step="0.01" min="0" name="value" value="{{ old('value') }}"
                           :placeholder="type === 'percent' ? 'e.g. 10' : 'e.g. 100'"
                           class="w-full px-3 py-2 border border-neutral-300 rounded-xs focus:outline-none focus:border-black">
                </div>

                <div x-show="type === 'percent'" x-cloak>
                    <label class="block font-bold uppercase tracking-wider text-neutral-700 mb-1">Max Discount Cap (৳, Optional)</label>
                    <input type="number" step="0.01" min="0" name="max_discount" value="{{ old('max_discount') }}"
                           placeholder="e.g. 300"
                           class="w-full px-3 py-2 border border-neutral-300 rounded-xs focus:outline-none focus:border-black">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold uppercase tracking-wider text-neutral-700 mb-1">Min Order (৳)</label>
                        <input type="number" step="1" min="0" name="min_order_amount" value="{{ old('min_order_amount', 0) }}"
                               placeholder="0"
                               class="w-full px-3 py-2 border border-neutral-300 rounded-xs focus:outline-none focus:border-black">
                    </div>
                    <div>
                        <label class="block font-bold uppercase tracking-wider text-neutral-700 mb-1">Usage Limit</label>
                        <input type="number" step="1" min="1" name="usage_limit" value="{{ old('usage_limit') }}"
                               placeholder="Unlimited"
                               class="w-full px-3 py-2 border border-neutral-300 rounded-xs focus:outline-none focus:border-black">
                    </div>
                </div>

                <div>
                    <label class="block font-bold uppercase tracking-wider text-neutral-700 mb-1">Expiry Date (Optional)</label>
                    <input type="datetime-local" name="expires_at" value="{{ old('expires_at') }}"
                           class="w-full px-3 py-2 border border-neutral-300 rounded-xs focus:outline-none focus:border-black">
                </div>

                <button type="submit"
                        class="w-full py-2.5 bg-[#1c1c1c] hover:bg-black text-white font-bold uppercase tracking-wider rounded-xs transition cursor-pointer">
                    + Create Coupon
                </button>
            </form>
        </div>

        <!-- Coupons List -->
        <div class="lg:col-span-2 bg-white border border-neutral-200 rounded-xs shadow-2xs overflow-hidden">
            <div class="p-5 border-b border-neutral-200 flex items-center justify-between">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-neutral-900">
                    Active &amp; Past Coupons ({{ $coupons->total() }})
                </h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-neutral-700">
                    <thead class="bg-neutral-50 border-b border-neutral-200 uppercase text-[10px] font-bold text-neutral-500">
                        <tr>
                            <th class="py-3 px-4">Code</th>
                            <th class="py-3 px-4">Benefit</th>
                            <th class="py-3 px-4">Min Order</th>
                            <th class="py-3 px-4">Used</th>
                            <th class="py-3 px-4">Expiry</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200">
                        @forelse($coupons as $coupon)
                            <tr class="hover:bg-neutral-50">
                                <td class="py-3.5 px-4 font-mono font-extrabold text-neutral-900">{{ $coupon->code }}</td>
                                <td class="py-3.5 px-4 font-bold text-emerald-700">
                                    {{ $coupon->discount_label }}
                                    @if($coupon->max_discount)
                                        <span class="block text-[10px] text-neutral-500 font-normal">Max ৳{{ number_format((float) $coupon->max_discount, 0) }}</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">৳{{ number_format((float) $coupon->min_order_amount, 0) }}</td>
                                <td class="py-3.5 px-4 font-mono">
                                    {{ $coupon->used_count }}{{ $coupon->usage_limit ? ' / ' . $coupon->usage_limit : '' }}
                                </td>
                                <td class="py-3.5 px-4 text-[11px] text-neutral-500">
                                    {{ $coupon->expires_at ? $coupon->expires_at->format('M d, Y') : 'No Expiry' }}
                                </td>
                                <td class="py-3.5 px-4">
                                    @if(! $coupon->is_active)
                                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase bg-neutral-100 text-neutral-600 border border-neutral-200 rounded-xs">Disabled</span>
                                    @elseif($coupon->isExpired())
                                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase bg-red-50 text-red-700 border border-red-200 rounded-xs">Expired</span>
                                    @elseif($coupon->isUsageExhausted())
                                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase bg-amber-50 text-amber-800 border border-amber-200 rounded-xs">Limit Reached</span>
                                    @else
                                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase bg-emerald-50 text-emerald-800 border border-emerald-200 rounded-xs">Active</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1.5">
                                    <form action="{{ route('admin.coupons.toggle', $coupon->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 border border-neutral-300 hover:border-black rounded-xs text-[10px] font-bold uppercase cursor-pointer">
                                            {{ $coupon->is_active ? 'Disable' : 'Enable' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.coupons.destroy', $coupon->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete coupon {{ $coupon->code }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 bg-red-50 text-red-700 border border-red-200 hover:bg-red-100 rounded-xs text-[10px] font-bold uppercase cursor-pointer">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-neutral-400">
                                    No coupons yet. Create your first promo code like <strong>EID10</strong> or <strong>FREEDELIVERY</strong> on the left!
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-neutral-200">
                {{ $coupons->links() }}
            </div>
        </div>
    </div>
@endsection
