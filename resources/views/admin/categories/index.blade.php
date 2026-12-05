@extends('admin.layouts.admin')

@section('title', 'Categories Management')
@section('header_title', 'Bag Categories & SEO')

@section('content')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8"
         x-data="{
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
             }
         }">
        
        <!-- Add Category Form -->
        <div class="bg-white border border-neutral-200 rounded-xs shadow-2xs p-6 h-fit">
            <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900 font-sans pb-3 border-b border-neutral-200 mb-4">
                CREATE NEW CATEGORY
            </h3>

            <form action="{{ route('admin.categories.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Category Name *</label>
                    <input type="text" name="name" required placeholder="e.g. Canvas Tote Bags"
                           class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">URL Slug (Optional)</label>
                    <input type="text" name="slug" placeholder="e.g. canvas-tote-bags"
                           class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Image URL</label>
                    <input type="text" name="image" placeholder="https://... or assets/images/..."
                           class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Or Upload Image</label>
                    <input type="file" name="image_file" accept="image/*"
                           class="w-full text-xs px-3.5 py-2 border border-neutral-300 bg-neutral-50">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Description</label>
                    <textarea name="description" rows="2" placeholder="Brief description..."
                              class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black"></textarea>
                </div>

                <div class="p-3 bg-[#faf9f7] border border-neutral-200 space-y-3">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-neutral-700">Category SEO (Optional)</span>
                    <input type="text" name="meta_title" placeholder="SEO Meta Title"
                           class="w-full text-xs px-3 py-2 border border-neutral-300 bg-white focus:outline-none focus:border-black">
                    <textarea name="meta_description" rows="2" placeholder="SEO Meta Description"
                              class="w-full text-xs px-3 py-2 border border-neutral-300 bg-white focus:outline-none focus:border-black"></textarea>
                    <input type="text" name="meta_keywords" placeholder="tote bag bangladesh, canvas tote..."
                           class="w-full text-xs px-3 py-2 border border-neutral-300 bg-white focus:outline-none focus:border-black">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Sort Order</label>
                    <input type="number" name="sort_order" value="1"
                           class="w-full text-xs px-3.5 py-2.5 border border-neutral-300 focus:outline-none focus:border-black">
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full bg-[#1c1c1c] text-white py-3 text-xs font-bold uppercase tracking-wider hover:bg-black transition cursor-pointer">
                        Add Category
                    </button>
                </div>
            </form>
        </div>

        <!-- Categories List Table -->
        <div class="lg:col-span-2 bg-white border border-neutral-200 rounded-xs shadow-2xs overflow-hidden">
            <div class="p-6 border-b border-neutral-200 flex items-center justify-between">
                <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900 font-sans">
                    EXISTING CATEGORIES ({{ $categories->count() }})
                </h3>
                <a href="{{ route('admin.seo.index') }}" class="text-[11px] font-bold uppercase text-[#c9a66b] hover:underline">
                    Open SEO Manager →
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-neutral-700">
                    <thead class="bg-neutral-50 border-b border-neutral-200 uppercase font-bold text-neutral-500 tracking-wider">
                        <tr>
                            <th class="py-3 px-4">Image</th>
                            <th class="py-3 px-4">Name</th>
                            <th class="py-3 px-4">Slug</th>
                            <th class="py-3 px-4">SEO</th>
                            <th class="py-3 px-4">Products</th>
                            <th class="py-3 px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200">
                        @foreach($categories as $category)
                            <tr class="hover:bg-neutral-50 transition">
                                <td class="py-3 px-4">
                                    <div class="w-10 h-10 rounded-full overflow-hidden border border-neutral-200">
                                        <img src="{{ $category->image_url }}" alt="{{ $category->name }}" class="w-full h-full object-cover">
                                    </div>
                                </td>
                                <td class="py-3 px-4 font-bold text-neutral-900">{{ $category->name }}</td>
                                <td class="py-3 px-4 text-neutral-400 font-mono text-[11px]">{{ $category->slug }}</td>
                                <td class="py-3 px-4">
                                    @if(!empty($category->meta_title) && !empty($category->meta_description))
                                        <span class="px-2 py-0.5 bg-green-100 text-green-800 text-[10px] font-bold uppercase rounded-xs">Custom SEO</span>
                                    @else
                                        <span class="px-2 py-0.5 bg-neutral-100 text-neutral-600 text-[10px] font-bold uppercase rounded-xs">Auto</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 font-semibold">{{ $category->products_count }} items</td>
                                <td class="py-3 px-4 text-right space-x-3 whitespace-nowrap">
                                    <button type="button"
                                            @click='openEdit(@json($category))'
                                            class="font-bold text-neutral-800 hover:text-[#c9a66b] uppercase text-[11px] cursor-pointer">
                                        Edit / SEO
                                    </button>
                                    <form action="{{ route('admin.categories.destroy', $category->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Delete this category?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-bold text-red-500 hover:underline uppercase text-[11px] cursor-pointer">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Edit Category & SEO Modal -->
        <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
            <div @click.away="editOpen = false" class="bg-white w-full max-w-lg rounded-xs shadow-2xl border border-neutral-200 max-h-[90vh] overflow-y-auto p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-200">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900">Edit Category &amp; SEO</h3>
                    <button type="button" @click="editOpen = false" class="text-neutral-400 hover:text-black text-lg cursor-pointer">✕</button>
                </div>

                <form :action="editAction" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-neutral-700 mb-1">Category Name *</label>
                            <input type="text" name="name" required x-model="editForm.name"
                                   class="w-full text-xs px-3 py-2 border border-neutral-300 focus:outline-none focus:border-black">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-neutral-700 mb-1">Slug</label>
                            <input type="text" name="slug" x-model="editForm.slug"
                                   class="w-full text-xs px-3 py-2 border border-neutral-300 focus:outline-none focus:border-black font-mono">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-neutral-700 mb-1">Image Path / URL</label>
                        <input type="text" name="image" x-model="editForm.image"
                               class="w-full text-xs px-3 py-2 border border-neutral-300 focus:outline-none focus:border-black font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-neutral-700 mb-1">Or Upload New Image</label>
                        <input type="file" name="image_file" accept="image/*"
                               class="w-full text-xs px-3 py-1.5 border border-neutral-300 bg-neutral-50">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-neutral-700 mb-1">Description</label>
                        <textarea name="description" rows="2" x-model="editForm.description"
                                  class="w-full text-xs px-3 py-2 border border-neutral-300 focus:outline-none focus:border-black"></textarea>
                    </div>

                    <div class="p-3 bg-[#faf9f7] border border-neutral-200 space-y-3">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-[#c9a66b]">Category SEO Settings</span>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-neutral-700 mb-1">Meta Title</label>
                            <input type="text" name="meta_title" x-model="editForm.meta_title" placeholder="e.g. Tote Bags Bangladesh | Moutoshi Handbag"
                                   class="w-full text-xs px-3 py-2 border border-neutral-300 bg-white focus:outline-none focus:border-black">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-neutral-700 mb-1">Meta Description</label>
                            <textarea name="meta_description" rows="2" x-model="editForm.meta_description" placeholder="1-2 sentences for Google search snippet..."
                                      class="w-full text-xs px-3 py-2 border border-neutral-300 bg-white focus:outline-none focus:border-black"></textarea>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-neutral-700 mb-1">Meta Keywords</label>
                            <input type="text" name="meta_keywords" x-model="editForm.meta_keywords" placeholder="tote bag, canvas tote bag bangladesh"
                                   class="w-full text-xs px-3 py-2 border border-neutral-300 bg-white focus:outline-none focus:border-black">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 items-center">
                        <div>
                            <label class="block text-xs font-bold uppercase text-neutral-700 mb-1">Sort Order</label>
                            <input type="number" name="sort_order" x-model="editForm.sort_order"
                                   class="w-full text-xs px-3 py-2 border border-neutral-300 focus:outline-none focus:border-black">
                        </div>
                        <label class="flex items-center gap-2 text-xs font-bold pt-4 cursor-pointer">
                            <input type="checkbox" name="is_featured" value="1" x-model="editForm.is_featured" class="w-4 h-4">
                            <span>Featured on Homepage</span>
                        </label>
                    </div>

                    <div class="pt-3 border-t border-neutral-200 flex justify-end gap-2">
                        <button type="button" @click="editOpen = false" class="px-4 py-2 border border-neutral-300 text-xs font-bold uppercase cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-[#1c1c1c] text-white text-xs font-bold uppercase hover:bg-black cursor-pointer">Save Category</button>
                    </div>
                </form>
            </div>
        </div>

    </div>

@endsection
