@extends('admin.layouts.admin')

@section('title', 'Product Reviews Moderation')
@section('header_title', 'Customer Reviews & Approval')

@section('content')

    <div class="space-y-6">
        <!-- Status Filter Tabs & Barcode Search -->
        <div class="bg-white border border-neutral-200 rounded-lg p-4 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-xs font-bold uppercase tracking-wider">
                <a href="{{ route('admin.reviews.index', array_filter(['status' => 'pending', 'q' => request('q')])) }}"
                   class="px-4 py-2 rounded-md border transition {{ $status === 'pending' ? 'bg-amber-600 text-white border-amber-600' : 'bg-white text-neutral-700 border-neutral-300 hover:border-black' }}">
                    Pending Approval ({{ $counts['pending'] }})
                </a>
                <a href="{{ route('admin.reviews.index', array_filter(['status' => 'approved', 'q' => request('q')])) }}"
                   class="px-4 py-2 rounded-md border transition {{ $status === 'approved' ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-white text-neutral-700 border-neutral-300 hover:border-black' }}">
                    Approved / Live ({{ $counts['approved'] }})
                </a>
                <a href="{{ route('admin.reviews.index', array_filter(['status' => 'all', 'q' => request('q')])) }}"
                   class="px-4 py-2 rounded-md border transition {{ $status === 'all' ? 'bg-[#1c1c1c] text-white border-[#1c1c1c]' : 'bg-white text-neutral-700 border-neutral-300 hover:border-black' }}">
                    All Reviews ({{ $counts['all'] }})
                </a>
            </div>
            <form method="GET" action="{{ route('admin.reviews.index') }}" class="flex items-center gap-2 w-full md:w-72">
                <input type="hidden" name="status" value="{{ $status }}">
                <div class="relative flex-1">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search product barcode, SKU, reviewer..."
                           class="w-full text-xs pl-9 pr-3 py-2 border border-neutral-300 rounded-md focus:outline-none focus:border-black">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-neutral-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5v14M7 5v14M10 5v14M14 5v14M17 5v14M21 5v14"/></svg>
                    </div>
                </div>
            </form>
        </div>

        <!-- Reviews Table -->
        <div class="bg-white border border-neutral-200 rounded-lg shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-neutral-700">
                    <thead class="bg-neutral-50 border-b border-neutral-200 text-[10px] uppercase font-bold text-neutral-500 tracking-wider">
                        <tr>
                            <th class="py-3.5 px-5">Product</th>
                            <th class="py-3.5 px-5">Customer</th>
                            <th class="py-3.5 px-5">Rating &amp; Review</th>
                            <th class="py-3.5 px-5">Status</th>
                            <th class="py-3.5 px-5">Submitted</th>
                            <th class="py-3.5 px-5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200">
                        @forelse($reviews as $review)
                            <tr class="hover:bg-neutral-50 transition align-top">
                                <td class="py-4 px-5 max-w-[220px]">
                                    @if($review->product)
                                        <a href="{{ route('product.show', $review->product->slug) }}#reviews" target="_blank" class="flex items-center gap-3 group">
                                            <img src="{{ $review->product->primary_image_url }}" alt="{{ $review->product->title }}" class="w-10 h-12 object-cover border border-neutral-200 shrink-0 rounded-xs">
                                            <span class="font-bold text-neutral-900 group-hover:text-[#c9a66b] line-clamp-2">{{ $review->product->title }}</span>
                                        </a>
                                    @else
                                        <span class="text-neutral-400">Deleted Product</span>
                                    @endif
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <span class="font-bold text-neutral-900 block">{{ $review->reviewer_name }}</span>
                                    <span class="text-[11px] text-neutral-500">{{ $review->reviewer_email }}</span>
                                </td>
                                <td class="py-4 px-5 max-w-md">
                                    <div class="flex items-center gap-1 text-[#c9a66b] text-sm leading-none mb-1">
                                        @for($i = 1; $i <= 5; $i++)
                                            <span>{{ $i <= $review->rating ? '★' : '☆' }}</span>
                                        @endfor
                                        <span class="ml-1 text-[11px] font-bold text-neutral-700">({{ $review->rating }}/5)</span>
                                    </div>
                                    @if($review->title)
                                        <div class="font-bold text-neutral-900 mb-0.5">{{ $review->title }}</div>
                                    @endif
                                    <p class="text-neutral-600 leading-relaxed">{{ $review->comment }}</p>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    @if($review->is_approved)
                                        <span class="px-2.5 py-1 bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px] font-bold uppercase rounded-full">
                                            ✓ Approved
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-bold uppercase rounded-full">
                                            ⏳ Pending
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 px-5 text-[11px] text-neutral-500 whitespace-nowrap">
                                    {{ $review->created_at->format('M d, Y h:i A') }}
                                </td>
                                <td class="py-4 px-5 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-2">
                                        @if(! $review->is_approved)
                                            <form action="{{ route('admin.reviews.approve', $review->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold uppercase tracking-wider rounded-md cursor-pointer transition">
                                                    ✓ Approve
                                                </button>
                                            </form>
                                        @else
                                            <form action="{{ route('admin.reviews.unapprove', $review->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 bg-neutral-200 hover:bg-neutral-300 text-neutral-800 text-[10px] font-bold uppercase tracking-wider rounded-md cursor-pointer transition">
                                                    Hide
                                                </button>
                                            </form>
                                        @endif

                                        <form action="{{ route('admin.reviews.destroy', $review->id) }}" method="POST" onsubmit="return confirm('Delete this customer review permanently?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-[10px] font-bold uppercase tracking-wider rounded-md cursor-pointer transition">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-neutral-400">
                                    No customer reviews found in this filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($reviews->hasPages())
                <div class="p-4 border-t border-neutral-200">
                    {{ $reviews->links() }}
                </div>
            @endif
        </div>
    </div>

@endsection
