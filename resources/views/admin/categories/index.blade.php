@extends('admin.layouts.admin')

@section('title', 'Categories')
@section('header_title', 'Categories')

@section('content')
    @php
        $totalCategories = $categories->count();
        $customSeoCount = $categories->filter(fn ($c) => ! empty($c->meta_title) && ! empty($c->meta_description))->count();
        $featuredCount = $categories->filter(fn ($c) => (bool) $c->is_featured)->count();
    @endphp

    <div x-data="categoriesManager()" @keydown.escape.window="closeModals()" class="space-y-5">

        <!-- Compact Summary Bar -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="bg-white border border-neutral-200/90 rounded-lg px-4 py-3.5">
                <p class="text-xs text-neutral-500 font-medium">Total Categories</p>
                <p class="text-xl font-semibold text-neutral-900 tabular-nums mt-0.5">{{ $totalCategories }}</p>
            </div>
            <div class="bg-white border border-neutral-200/90 rounded-lg px-4 py-3.5">
                <p class="text-xs text-neutral-500 font-medium">Custom SEO Ready</p>
                <p class="text-xl font-semibold text-emerald-700 tabular-nums mt-0.5">{{ $customSeoCount }} <span class="text-xs font-normal text-neutral-400">/ {{ $totalCategories }}</span></p>
            </div>
            <div class="bg-white border border-neutral-200/90 rounded-lg px-4 py-3.5">
                <p class="text-xs text-neutral-500 font-medium">Featured on Home</p>
                <p class="text-xl font-semibold text-neutral-900 tabular-nums mt-0.5">{{ $featuredCount }}</p>
            </div>
            <div class="bg-white border border-neutral-200/90 rounded-lg px-4 py-3.5">
                <p class="text-xs text-neutral-500 font-medium">Total Assigned Bags</p>
                <p class="text-xl font-semibold text-neutral-900 tabular-nums mt-0.5">{{ $categories->sum('products_count') }}</p>
            </div>
        </div>

        <!-- Full-Width Table Card -->
        <div class="bg-white border border-neutral-200/90 rounded-lg shadow-2xs overflow-hidden">
            <!-- Table Toolbar -->
            <div class="px-5 py-4 border-b border-neutral-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3 flex-wrap">
                    <div class="relative w-full sm:w-64">
                        <svg class="w-4 h-4 text-neutral-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text"
                               x-model="search"
                               placeholder="Search category or slug..."
                               class="w-full pl-9 pr-3 py-2 text-xs bg-neutral-50 border border-neutral-200 rounded-md focus:bg-white focus:outline-none focus:border-neutral-900 transition">
                    </div>

                    <div class="inline-flex rounded-md border border-neutral-200 bg-neutral-50 p-0.5 text-xs">
                        <button type="button" @click="seoFilter = 'all'"
                                :class="seoFilter === 'all' ? 'bg-white text-neutral-900 shadow-2xs font-semibold' : 'text-neutral-600 hover:text-neutral-900'"
                                class="px-2.5 py-1 rounded-xs transition cursor-pointer">
                            All
                        </button>
                        <button type="button" @click="seoFilter = 'custom'"
                                :class="seoFilter === 'custom' ? 'bg-white text-neutral-900 shadow-2xs font-semibold' : 'text-neutral-600 hover:text-neutral-900'"
                                class="px-2.5 py-1 rounded-xs transition cursor-pointer">
                            Custom SEO
                        </button>
                        <button type="button" @click="seoFilter = 'auto'"
                                :class="seoFilter === 'auto' ? 'bg-white text-neutral-900 shadow-2xs font-semibold' : 'text-neutral-600 hover:text-neutral-900'"
                                class="px-2.5 py-1 rounded-xs transition cursor-pointer">
                            Auto SEO
                        </button>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <a href="{{ route('admin.seo.index') }}"
                       class="px-3.5 py-2 text-xs font-medium text-neutral-700 bg-white border border-neutral-300 rounded-md hover:border-neutral-900 hover:text-neutral-900 transition whitespace-nowrap">
                        SEO Manager
                    </a>
                    <button type="button"
                            @click="createOpen = true"
                            class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-neutral-900 hover:bg-black rounded-md transition cursor-pointer whitespace-nowrap">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Add Category
                    </button>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-neutral-50/80 border-b border-neutral-200 text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                            <th class="py-3 px-5">Category</th>
                            <th class="py-3 px-4">URL Slug</th>
                            <th class="py-3 px-4">SEO Status</th>
                            <th class="py-3 px-4 text-center">Order</th>
                            <th class="py-3 px-4 text-right">Products</th>
                            <th class="py-3 px-5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 text-[13px] text-neutral-700">
                        @forelse($categories as $category)
                            @php
                                $hasCustomSeo = ! empty($category->meta_title) && ! empty($category->meta_description);
                                $searchIndex = strtolower($category->name . ' ' . $category->slug);
                            @endphp
                            <tr class="hover:bg-neutral-50/70 transition"
                                x-show="matchesRow(@js($searchIndex), @js($hasCustomSeo ? 'custom' : 'auto'))">
                                <td class="py-3.5 px-5">
                                    <div class="flex items-center gap-3 min-w-[200px]">
                                        <div class="w-10 h-10 rounded-md overflow-hidden border border-neutral-200 bg-neutral-100 shrink-0">
                                            <img src="{{ $category->image_url }}" alt="{{ $category->name }}" class="w-full h-full object-cover" loading="lazy">
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <span class="font-semibold text-neutral-900 truncate">{{ $category->name }}</span>
                                                @if($category->is_featured)
                                                    <span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-medium bg-amber-50 text-amber-800 border border-amber-200/80 rounded-sm whitespace-nowrap">
                                                        Featured
                                                    </span>
                                                @endif
                                            </div>
                                            @if($category->description)
                                                <p class="text-xs text-neutral-400 truncate max-w-xs mt-0.5">{{ $category->description }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <a href="{{ route('shop.index', $category->slug) }}" target="_blank" rel="noopener noreferrer"
                                       class="font-mono text-xs text-neutral-500 hover:text-neutral-900 hover:underline">
                                        /{{ $category->slug }}
                                    </a>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    @if($hasCustomSeo)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200/80 whitespace-nowrap">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Custom SEO
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-neutral-100 text-neutral-600 border border-neutral-200/80 whitespace-nowrap">
                                            <span class="w-1.5 h-1.5 rounded-full bg-neutral-400"></span>
                                            Auto
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-center tabular-nums text-xs text-neutral-500 whitespace-nowrap">
                                    {{ $category->sort_order ?? 0 }}
                                </td>
                                <td class="py-3.5 px-4 text-right tabular-nums whitespace-nowrap">
                                    <span class="font-semibold text-neutral-900">{{ $category->products_count }}</span>
                                    <span class="text-xs text-neutral-400">{{ $category->products_count === 1 ? 'bag' : 'bags' }}</span>
                                </td>
                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <button type="button"
                                                @click="openEdit(@js($category))"
                                                class="px-2.5 py-1.5 text-xs font-medium text-neutral-700 bg-white border border-neutral-200 rounded-md hover:border-neutral-900 hover:text-neutral-900 transition cursor-pointer">
                                            Edit
                                        </button>
                                        <form action="{{ route('admin.categories.destroy', $category->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Delete category {{ addslashes($category->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-2.5 py-1.5 text-xs font-medium text-red-600 bg-white border border-neutral-200 rounded-md hover:bg-red-50 hover:border-red-200 transition cursor-pointer">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-sm text-neutral-400">
                                    No categories created yet. Click <strong>Add Category</strong> to create your first one.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Create Category Modal -->
        <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div @click.away="createOpen = false" class="bg-white w-full max-w-lg rounded-lg shadow-2xl border border-neutral-200 max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-neutral-200 flex items-center justify-between sticky top-0 bg-white z-10">
                    <div>
                        <h3 class="text-sm font-semibold text-neutral-900">New Category</h3>
                        <p class="text-xs text-neutral-500 mt-0.5">Add a collection category and optional SEO metadata.</p>
                    </div>
                    <button type="button" @click="createOpen = false" class="text-neutral-400 hover:text-neutral-900 p-1 cursor-pointer" aria-label="Close">✕</button>
                </div>

                <form action="{{ route('admin.categories.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">Category Name <span class="text-red-500">*</span></label>
                            <input type="text" name="name" required value="{{ old('name') }}" placeholder="e.g. Canvas Tote Bags"
                                   class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">URL Slug <span class="text-neutral-400 font-normal">(optional)</span></label>
                            <input type="text" name="slug" value="{{ old('slug') }}" placeholder="canvas-tote-bags"
                                   class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900 font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">Image URL</label>
                            <input type="text" name="image" value="{{ old('image') }}" placeholder="https://... or assets/images/..."
                                   class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">Or Upload Image</label>
                            <input type="file" name="image_file" accept="image/*"
                                   class="w-full text-xs px-3 py-2 border border-neutral-300 rounded-md bg-neutral-50">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-neutral-700 mb-1.5">Description</label>
                        <textarea name="description" rows="2" placeholder="Short description for the collection page..."
                                  class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">{{ old('description') }}</textarea>
                    </div>

                    <div class="p-4 bg-neutral-50 border border-neutral-200/80 rounded-md space-y-3">
                        <span class="block text-xs font-semibold text-neutral-800">SEO Settings <span class="font-normal text-neutral-400">(Optional)</span></span>
                        <input type="text" name="meta_title" value="{{ old('meta_title') }}" placeholder="SEO Meta Title"
                               class="w-full text-xs px-3 py-2 border border-neutral-300 rounded-md bg-white focus:outline-none focus:border-neutral-900">
                        <textarea name="meta_description" rows="2" placeholder="SEO Meta Description"
                                  class="w-full text-xs px-3 py-2 border border-neutral-300 rounded-md bg-white focus:outline-none focus:border-neutral-900">{{ old('meta_description') }}</textarea>
                        <input type="text" name="meta_keywords" value="{{ old('meta_keywords') }}" placeholder="tote bag bangladesh, canvas tote..."
                               class="w-full text-xs px-3 py-2 border border-neutral-300 rounded-md bg-white focus:outline-none focus:border-neutral-900">
                    </div>

                    <div class="grid grid-cols-2 gap-4 items-center">
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">Sort Order</label>
                            <input type="number" name="sort_order" value="{{ old('sort_order', 1) }}"
                                   class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">
                        </div>
                        <label class="flex items-center gap-2 text-xs font-medium text-neutral-700 pt-5 cursor-pointer">
                            <input type="checkbox" name="is_featured" value="1" checked class="w-4 h-4 rounded-xs">
                            <span>Featured on Homepage</span>
                        </label>
                    </div>

                    <div class="pt-4 border-t border-neutral-200 flex items-center justify-end gap-2">
                        <button type="button" @click="createOpen = false" class="px-4 py-2 text-xs font-medium text-neutral-700 border border-neutral-300 rounded-md hover:bg-neutral-50 cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 text-xs font-semibold text-white bg-neutral-900 hover:bg-black rounded-md cursor-pointer">Create Category</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Category & SEO Modal -->
        <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div @click.away="editOpen = false" class="bg-white w-full max-w-lg rounded-lg shadow-2xl border border-neutral-200 max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-neutral-200 flex items-center justify-between sticky top-0 bg-white z-10">
                    <div>
                        <h3 class="text-sm font-semibold text-neutral-900">Edit Category &amp; SEO</h3>
                        <p class="text-xs text-neutral-500 mt-0.5" x-text="'/' + editForm.slug"></p>
                    </div>
                    <button type="button" @click="editOpen = false" class="text-neutral-400 hover:text-neutral-900 p-1 cursor-pointer" aria-label="Close">✕</button>
                </div>

                <form :action="editAction" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">Category Name <span class="text-red-500">*</span></label>
                            <input type="text" name="name" required x-model="editForm.name"
                                   class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">URL Slug</label>
                            <input type="text" name="slug" x-model="editForm.slug"
                                   class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900 font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">Image Path / URL</label>
                            <input type="text" name="image" x-model="editForm.image"
                                   class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">Or Upload New Image</label>
                            <input type="file" name="image_file" accept="image/*"
                                   class="w-full text-xs px-3 py-2 border border-neutral-300 rounded-md bg-neutral-50">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-neutral-700 mb-1.5">Description</label>
                        <textarea name="description" rows="2" x-model="editForm.description"
                                  class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900"></textarea>
                    </div>

                    <div class="p-4 bg-neutral-50 border border-neutral-200/80 rounded-md space-y-3">
                        <span class="block text-xs font-semibold text-neutral-800">Category SEO Settings</span>
                        <div>
                            <label class="block text-[11px] font-medium text-neutral-600 mb-1">Meta Title</label>
                            <input type="text" name="meta_title" x-model="editForm.meta_title" placeholder="e.g. Tote Bags Bangladesh | Moutoshi Handbag"
                                   class="w-full text-xs px-3 py-2 border border-neutral-300 rounded-md bg-white focus:outline-none focus:border-neutral-900">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-neutral-600 mb-1">Meta Description</label>
                            <textarea name="meta_description" rows="2" x-model="editForm.meta_description" placeholder="1-2 sentences for Google search snippet..."
                                      class="w-full text-xs px-3 py-2 border border-neutral-300 rounded-md bg-white focus:outline-none focus:border-neutral-900"></textarea>
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-neutral-600 mb-1">Meta Keywords</label>
                            <input type="text" name="meta_keywords" x-model="editForm.meta_keywords" placeholder="tote bag, canvas tote bag bangladesh"
                                   class="w-full text-xs px-3 py-2 border border-neutral-300 rounded-md bg-white focus:outline-none focus:border-neutral-900">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 items-center">
                        <div>
                            <label class="block text-xs font-medium text-neutral-700 mb-1.5">Sort Order</label>
                            <input type="number" name="sort_order" x-model="editForm.sort_order"
                                   class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">
                        </div>
                        <label class="flex items-center gap-2 text-xs font-medium text-neutral-700 pt-5 cursor-pointer">
                            <input type="checkbox" name="is_featured" value="1" x-model="editForm.is_featured" class="w-4 h-4 rounded-xs">
                            <span>Featured on Homepage</span>
                        </label>
                    </div>

                    <div class="pt-4 border-t border-neutral-200 flex items-center justify-end gap-2">
                        <button type="button" @click="editOpen = false" class="px-4 py-2 text-xs font-medium text-neutral-700 border border-neutral-300 rounded-md hover:bg-neutral-50 cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 text-xs font-semibold text-white bg-neutral-900 hover:bg-black rounded-md cursor-pointer">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection

@push('scripts')
<script>
function categoriesManager() {
    return {
        search: '',
        seoFilter: 'all',
        createOpen: {{ $errors->any() ? 'true' : 'false' }},
        editOpen: false,
        editAction: '',
        editForm: {
            id: null,
            name: '',
            slug: '',
            image: '',
            description: '',
            sort_order: 1,
            is_featured: true,
            meta_title: '',
            meta_description: '',
            meta_keywords: ''
        },
        matchesRow(haystack, seoType) {
            if (this.seoFilter !== 'all' && this.seoFilter !== seoType) {
                return false;
            }
            const q = this.search.trim().toLowerCase();
            return q === '' || haystack.includes(q);
        },
        openEdit(cat) {
            this.editAction = '{{ url('admin/categories') }}/' + cat.id;
            this.editForm = {
                id: cat.id,
                name: cat.name || '',
                slug: cat.slug || '',
                image: cat.image || '',
                description: cat.description || '',
                sort_order: cat.sort_order ?? 1,
                is_featured: Boolean(cat.is_featured),
                meta_title: cat.meta_title || '',
                meta_description: cat.meta_description || '',
                meta_keywords: cat.meta_keywords || ''
            };
            this.editOpen = true;
        },
        closeModals() {
            this.createOpen = false;
            this.editOpen = false;
        }
    };
}
</script>
@endpush
