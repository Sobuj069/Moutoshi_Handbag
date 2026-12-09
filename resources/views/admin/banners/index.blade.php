@extends('admin.layouts.admin')

@section('title', 'Hero Sliders')
@section('header_title', 'Hero Slideshow Banners')

@section('content')
    <div x-data="bannersManager()" @keydown.escape.window="createOpen = false" class="space-y-5">

        <!-- Full-Width Hero Sliders Table Card -->
        <div class="bg-white border border-neutral-200/90 rounded-lg shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-neutral-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-neutral-900">
                        Homepage Slides
                        <span class="ml-1.5 px-2 py-0.5 text-xs font-medium bg-neutral-100 text-neutral-600 rounded-full tabular-nums">{{ $banners->count() }}</span>
                    </h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Manage hero banners shown at the top of the storefront.</p>
                </div>

                <button type="button"
                        @click="createOpen = true"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-neutral-900 hover:bg-black rounded-md transition cursor-pointer whitespace-nowrap">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Add Slide
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-neutral-50/80 border-b border-neutral-200 text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                            <th class="py-3 px-5">Preview</th>
                            <th class="py-3 px-4">Slide Content</th>
                            <th class="py-3 px-4">CTA Button</th>
                            <th class="py-3 px-4 text-center">Order</th>
                            <th class="py-3 px-5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 text-[13px] text-neutral-700">
                        @forelse($banners as $banner)
                            <tr class="hover:bg-neutral-50/70 transition">
                                <td class="py-3.5 px-5 w-40">
                                    <div class="w-32 h-20 rounded-md overflow-hidden border border-neutral-200 bg-neutral-900 shrink-0">
                                        <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" class="w-full h-full object-cover" loading="lazy">
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 max-w-md">
                                    @if($banner->badge)
                                        <span class="inline-block text-[10px] font-semibold uppercase tracking-wider text-[#b38c4c] mb-0.5">{{ $banner->badge }}</span>
                                    @endif
                                    <div class="font-semibold text-neutral-900">{{ $banner->title }}</div>
                                    @if($banner->subtitle)
                                        <p class="text-xs text-neutral-500 mt-0.5 line-clamp-2">{{ $banner->subtitle }}</p>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="text-xs font-medium text-neutral-900">{{ $banner->button_text ?: 'SHOP NOW' }}</div>
                                    <span class="font-mono text-[11px] text-neutral-400">{{ $banner->button_url ?: '/' }}</span>
                                </td>
                                <td class="py-3.5 px-4 text-center tabular-nums text-xs text-neutral-500 whitespace-nowrap">
                                    {{ $banner->sort_order ?? 1 }}
                                </td>
                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    <form action="{{ route('admin.banners.destroy', $banner->id) }}" method="POST" onsubmit="return confirm('Delete this banner slide?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-2.5 py-1.5 text-xs font-medium text-red-600 bg-white border border-neutral-200 rounded-md hover:bg-red-50 hover:border-red-200 transition cursor-pointer">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-sm text-neutral-400">
                                    No hero slides added yet. Click <strong>Add Slide</strong> to upload a homepage banner.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add Hero Slide Modal -->
        <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div @click.away="createOpen = false" class="bg-white w-full max-w-lg rounded-lg shadow-2xl border border-neutral-200 max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-neutral-200 flex items-center justify-between sticky top-0 bg-white z-10">
                    <div>
                        <h3 class="text-sm font-semibold text-neutral-900">Add Hero Slide</h3>
                        <p class="text-xs text-neutral-500 mt-0.5">Upload a banner image and set the headline &amp; link.</p>
                    </div>
                    <button type="button" @click="createOpen = false" class="text-neutral-400 hover:text-neutral-900 p-1 cursor-pointer" aria-label="Close">✕</button>
                </div>

                <form action="{{ route('admin.banners.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">Badge Tag</label>
                            <input type="text" name="badge" value="{{ old('badge') }}" placeholder="e.g. NEW SEASON DROP"
                                   class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">Sort Order</label>
                            <input type="number" name="sort_order" value="{{ old('sort_order', 1) }}"
                                   class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-neutral-700 mb-1.5">Slide Title <span class="text-red-500">*</span></label>
                        <input type="text" name="title" required value="{{ old('title') }}" placeholder="e.g. TIMELESS ELEGANCE"
                               class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-neutral-700 mb-1.5">Subtitle</label>
                        <textarea name="subtitle" rows="2" placeholder="Description under title..."
                                  class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">{{ old('subtitle') }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">Button Text</label>
                            <input type="text" name="button_text" value="{{ old('button_text', 'SHOP NOW') }}"
                                   class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">Button Link</label>
                            <input type="text" name="button_url" value="{{ old('button_url', '/collections/women') }}"
                                   class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900 font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">Image URL</label>
                            <input type="url" name="image_url" value="{{ old('image_url') }}" placeholder="https://..."
                                   class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">Or Upload Image</label>
                            <input type="file" name="image_file" accept="image/*"
                                   class="w-full text-xs px-3 py-2 border border-neutral-300 rounded-md bg-neutral-50">
                        </div>
                    </div>

                    <div class="pt-4 border-t border-neutral-200 flex items-center justify-end gap-2">
                        <button type="button" @click="createOpen = false" class="px-4 py-2 text-xs font-medium text-neutral-700 border border-neutral-300 rounded-md hover:bg-neutral-50 cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 text-xs font-semibold text-white bg-neutral-900 hover:bg-black rounded-md cursor-pointer">Save Slide</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection

@push('scripts')
<script>
function bannersManager() {
    return {
        createOpen: {{ $errors->any() ? 'true' : 'false' }}
    };
}
</script>
@endpush
