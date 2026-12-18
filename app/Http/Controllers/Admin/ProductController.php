<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Services\BarcodeService;
use App\Services\FacebookPageSyncService;
use App\Services\ProductAiImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['category', 'images', 'variants'])->latest();

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $normalizedCode = ltrim($q, '#');
            $query->where(function ($sub) use ($q, $normalizedCode) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$normalizedCode}%")
                    ->orWhere('barcode', 'like', "%{$normalizedCode}%")
                    ->orWhere('slug', 'like', "%{$normalizedCode}%");
            });
        }

        if ($request->filled('section')) {
            match ($request->section) {
                'featured' => $query->where('is_featured', true),
                'sale' => $query->where('is_sale', true),
                'new' => $query->where('is_new', true),
                'active' => $query->where('is_active', true),
                'draft' => $query->where('is_active', false),
                default => null,
            };
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $counts = [
            'all' => Product::count(),
            'featured' => Product::where('is_featured', true)->count(),
            'sale' => Product::where('is_sale', true)->count(),
            'new' => Product::where('is_new', true)->count(),
            'active' => Product::where('is_active', true)->count(),
            'draft' => Product::where('is_active', false)->count(),
        ];

        $categories = Category::orderBy('name')->get();
        $products = $query->paginate(15)->withQueryString();
        $barcodePrefix = (string) Setting::get('barcode_prefix', '8801');
        $barcodeBrandLabel = (string) Setting::get('barcode_brand_label', 'MOUTOSHI HANDBAG');
        $barcodeDesign = BarcodeService::getDesignConfig();

        return view('admin.products.index', compact('products', 'counts', 'categories', 'barcodePrefix', 'barcodeBrandLabel', 'barcodeDesign'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.products.create', compact('categories'));
    }

    public function aiImportAnalyze(Request $request, ProductAiImportService $aiService)
    {
        $request->validate([
            'url' => 'required|url',
        ]);

        $result = $aiService->importFromUrl($request->url);

        return response()->json($result);
    }

    public function aiImportQuickCreate(Request $request, ProductAiImportService $aiService)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'price' => 'required|numeric|min:0',
            'primary_image_path' => 'required|string',
        ]);

        $product = $aiService->createProductFromData($request->all());

        return response()->json([
            'success' => true,
            'message' => "Product '{$product->title}' imported and published successfully!",
            'redirect_url' => route('admin.products.index'),
            'product' => $product,
        ]);
    }

    public function facebookSync(Request $request, FacebookPageSyncService $fbService)
    {
        if ($request->filled('fb_default_status') && in_array($request->fb_default_status, ['active', 'draft'], true)) {
            Setting::set('fb_default_status', $request->fb_default_status);
        }
        if ($request->filled('fb_filter_mode') && in_array($request->fb_filter_mode, ['product_only', 'all_posts'], true)) {
            Setting::set('fb_filter_mode', $request->fb_filter_mode);
        }

        $limit = (int) $request->input('limit', 10);
        $ignoreFilter = $request->boolean('ignore_filter', false);

        $result = $fbService->syncRecentPosts($limit, $ignoreFilter);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($result);
        }

        if ($result['success']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message']);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'sku' => 'nullable|string|max:50',
            'barcode' => 'nullable|string|max:64|unique:products,barcode',
            'price' => 'required|numeric|min:0',
            'compare_at_price' => 'nullable|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'primary_image' => 'nullable|string',
            'ai_downloaded_image' => 'nullable|string',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'short_description' => 'nullable|string',
            'description' => 'nullable|string',
            'gallery_images' => 'nullable|array',
            'gallery_images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'slug' => 'nullable|string|max:255',
            'focus_keyword' => 'nullable|string|max:120',
            'meta_title' => 'nullable|string|max:160',
            'meta_description' => 'nullable|string|max:320',
            'meta_keywords' => 'nullable|string|max:500',
        ]);

        $baseSlug = Str::slug($request->filled('slug') ? $request->slug : $request->title);
        if ($baseSlug === '') {
            $baseSlug = 'product-'.Str::lower(Str::random(6));
        }
        $slug = $baseSlug;
        $count = Product::where('slug', 'like', "{$baseSlug}%")->count();
        if ($count > 0 && Product::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-".($count + 1);
        }

        $imagePath = $request->primary_image;
        if ($request->hasFile('image_file')) {
            $imagePath = $request->file('image_file')->store('products', 'public');
            $uploadsDir = public_path('uploads/products');
            if (! is_dir($uploadsDir)) {
                @mkdir($uploadsDir, 0755, true);
            }
            @copy(storage_path('app/public/'.$imagePath), $uploadsDir.'/'.basename($imagePath));

            if (! is_link(public_path('storage'))) {
                $storagePubDir = public_path('storage/products');
                if (! is_dir($storagePubDir)) {
                    @mkdir($storagePubDir, 0755, true);
                }
                @copy(storage_path('app/public/'.$imagePath), $storagePubDir.'/'.basename($imagePath));
            }
        } elseif ($request->filled('ai_downloaded_image')) {
            $imagePath = $request->ai_downloaded_image;
        }

        $product = Product::create([
            'title' => $request->title,
            'slug' => $slug,
            'category_id' => $request->category_id,
            'sku' => $request->sku ?? ('MH-PROD-'.strtoupper(Str::random(4))),
            'barcode' => $request->filled('barcode') ? trim((string) $request->barcode) : null,
            'price' => $request->price,
            'compare_at_price' => $request->compare_at_price,
            'stock' => $request->stock,
            'primary_image' => $imagePath,
            'short_description' => $request->short_description,
            'description' => $request->description,
            'is_featured' => $request->boolean('is_featured'),
            'is_sale' => $request->boolean('is_sale'),
            'is_new' => $request->boolean('is_new'),
            'is_customizable' => $request->boolean('is_customizable'),
            'is_active' => $request->boolean('is_active', true),
            'focus_keyword' => $request->input('focus_keyword'),
            'meta_title' => $request->input('meta_title'),
            'meta_description' => $request->input('meta_description'),
            'meta_keywords' => $request->input('meta_keywords'),
        ]);

        // Process manually uploaded gallery images
        $sort = 1;
        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $file) {
                if ($file && $file->isValid()) {
                    $gPath = $file->store('products', 'public');
                    $uploadsDir = public_path('uploads/products');
                    if (! is_dir($uploadsDir)) {
                        @mkdir($uploadsDir, 0755, true);
                    }
                    @copy(storage_path('app/public/'.$gPath), $uploadsDir.'/'.basename($gPath));

                    if (! is_link(public_path('storage'))) {
                        $storagePubDir = public_path('storage/products');
                        if (! is_dir($storagePubDir)) {
                            @mkdir($storagePubDir, 0755, true);
                        }
                        @copy(storage_path('app/public/'.$gPath), $storagePubDir.'/'.basename($gPath));
                    }

                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_url' => $gPath,
                        'is_primary' => false,
                        'sort_order' => $sort++,
                    ]);
                }
            }
        }

        if ($request->filled('ai_gallery_images')) {
            // Attach gallery images if available from AI import
            $gallery = is_array($request->ai_gallery_images) ? $request->ai_gallery_images : json_decode($request->ai_gallery_images, true);
            if (is_array($gallery)) {
                foreach ($gallery as $g) {
                    $gPath = is_array($g) ? ($g['path'] ?? null) : $g;
                    if ($gPath) {
                        ProductImage::create([
                            'product_id' => $product->id,
                            'image_url' => $gPath,
                            'is_primary' => false,
                            'sort_order' => $sort++,
                        ]);
                    }
                }
            }
        }

        // Process variants if provided
        if ($request->filled('variant_names')) {
            $names = explode(',', $request->variant_names);
            foreach ($names as $name) {
                $name = trim($name);
                if ($name) {
                    ProductVariant::create([
                        'product_id' => $product->id,
                        'name' => $name,
                        'stock' => 15,
                    ]);
                }
            }
        }

        return redirect()->route('admin.products.index')->with('success', 'Product created successfully with all images.');
    }

    public function edit(Product $product)
    {
        $categories = Category::orderBy('name')->get();
        $product->load(['variants', 'images']);

        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'sku' => 'nullable|string|max:50',
            'barcode' => 'nullable|string|max:64|unique:products,barcode,'.$product->id,
            'price' => 'required|numeric|min:0',
            'compare_at_price' => 'nullable|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'primary_image' => 'nullable|string',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'short_description' => 'nullable|string',
            'description' => 'nullable|string',
            'gallery_images' => 'nullable|array',
            'gallery_images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'slug' => 'nullable|string|max:255',
            'focus_keyword' => 'nullable|string|max:120',
            'meta_title' => 'nullable|string|max:160',
            'meta_description' => 'nullable|string|max:320',
            'meta_keywords' => 'nullable|string|max:500',
        ]);

        $imagePath = $product->primary_image;
        if ($request->hasFile('image_file')) {
            $imagePath = $request->file('image_file')->store('products', 'public');
            $uploadsDir = public_path('uploads/products');
            if (! is_dir($uploadsDir)) {
                @mkdir($uploadsDir, 0755, true);
            }
            @copy(storage_path('app/public/'.$imagePath), $uploadsDir.'/'.basename($imagePath));

            if (! is_link(public_path('storage'))) {
                $storagePubDir = public_path('storage/products');
                if (! is_dir($storagePubDir)) {
                    @mkdir($storagePubDir, 0755, true);
                }
                @copy(storage_path('app/public/'.$imagePath), $storagePubDir.'/'.basename($imagePath));
            }
        } elseif ($request->filled('primary_image')) {
            $imagePath = $request->primary_image;
        }

        $slug = $product->slug;
        if ($request->filled('slug')) {
            $candidateSlug = Str::slug($request->slug);
            if ($candidateSlug !== '' && $candidateSlug !== $product->slug) {
                if (Product::where('slug', $candidateSlug)->where('id', '!=', $product->id)->exists()) {
                    $candidateSlug .= '-'.$product->id;
                }
                $slug = $candidateSlug;
            }
        }

        $product->update([
            'title' => $request->title,
            'slug' => $slug,
            'category_id' => $request->category_id,
            'sku' => $request->sku,
            'barcode' => $request->filled('barcode') ? trim((string) $request->barcode) : $product->resolved_barcode,
            'price' => $request->price,
            'compare_at_price' => $request->compare_at_price,
            'stock' => $request->stock,
            'primary_image' => $imagePath,
            'short_description' => $request->short_description,
            'description' => $request->description,
            'is_featured' => $request->boolean('is_featured'),
            'is_sale' => $request->boolean('is_sale'),
            'is_new' => $request->boolean('is_new'),
            'is_customizable' => $request->boolean('is_customizable'),
            'is_active' => $request->boolean('is_active'),
            'focus_keyword' => $request->input('focus_keyword'),
            'meta_title' => $request->input('meta_title'),
            'meta_description' => $request->input('meta_description'),
            'meta_keywords' => $request->input('meta_keywords'),
        ]);

        // Process deletion of requested gallery images
        if ($request->filled('delete_gallery_images')) {
            $delIds = is_array($request->delete_gallery_images)
                ? $request->delete_gallery_images
                : explode(',', $request->delete_gallery_images);

            $imagesToDelete = ProductImage::where('product_id', $product->id)
                ->whereIn('id', $delIds)
                ->get();

            foreach ($imagesToDelete as $delImg) {
                @unlink(storage_path('app/public/'.$delImg->image_url));
                @unlink(public_path('uploads/'.$delImg->image_url));
                @unlink(public_path('storage/'.$delImg->image_url));
                $delImg->delete();
            }
        }

        // Process new gallery images upload
        if ($request->hasFile('gallery_images')) {
            $sort = ($product->images()->max('sort_order') ?? 0) + 1;
            foreach ($request->file('gallery_images') as $file) {
                if ($file && $file->isValid()) {
                    $gPath = $file->store('products', 'public');
                    $uploadsDir = public_path('uploads/products');
                    if (! is_dir($uploadsDir)) {
                        @mkdir($uploadsDir, 0755, true);
                    }
                    @copy(storage_path('app/public/'.$gPath), $uploadsDir.'/'.basename($gPath));

                    if (! is_link(public_path('storage'))) {
                        $storagePubDir = public_path('storage/products');
                        if (! is_dir($storagePubDir)) {
                            @mkdir($storagePubDir, 0755, true);
                        }
                        @copy(storage_path('app/public/'.$gPath), $storagePubDir.'/'.basename($gPath));
                    }

                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_url' => $gPath,
                        'is_primary' => false,
                        'sort_order' => $sort++,
                    ]);
                }
            }
        }

        if ($request->filled('variant_names')) {
            ProductVariant::where('product_id', $product->id)->delete();
            $names = explode(',', $request->variant_names);
            foreach ($names as $name) {
                $name = trim($name);
                if ($name) {
                    ProductVariant::create([
                        'product_id' => $product->id,
                        'name' => $name,
                        'stock' => 15,
                    ]);
                }
            }
        }

        return redirect()->route('admin.products.index')->with('success', 'Product updated successfully.');
    }

    public function deleteGalleryImage(ProductImage $image)
    {
        @unlink(storage_path('app/public/'.$image->image_url));
        @unlink(public_path('uploads/'.$image->image_url));
        @unlink(public_path('storage/'.$image->image_url));
        $image->delete();

        return response()->json([
            'success' => true,
            'message' => 'Gallery image deleted successfully.',
        ]);
    }

    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|string|in:mark_featured,unmark_featured,mark_sale,unmark_sale,mark_new,unmark_new,set_active,set_draft,delete',
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'exists:products,id',
        ]);

        $ids = $request->product_ids;
        $count = count($ids);

        match ($request->action) {
            'mark_featured' => Product::whereIn('id', $ids)->update(['is_featured' => true]),
            'unmark_featured' => Product::whereIn('id', $ids)->update(['is_featured' => false]),
            'mark_sale' => Product::whereIn('id', $ids)->update(['is_sale' => true]),
            'unmark_sale' => Product::whereIn('id', $ids)->update(['is_sale' => false]),
            'mark_new' => Product::whereIn('id', $ids)->update(['is_new' => true]),
            'unmark_new' => Product::whereIn('id', $ids)->update(['is_new' => false]),
            'set_active' => Product::whereIn('id', $ids)->update(['is_active' => true]),
            'set_draft' => Product::whereIn('id', $ids)->update(['is_active' => false]),
            'delete' => Product::whereIn('id', $ids)->delete(),
        };

        return back()->with('success', "Bulk action applied successfully to {$count} product(s).");
    }

    public function printBarcodes(Request $request)
    {
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn (string $v): int => (int) trim($v))
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        $query = Product::with('category')->orderBy('id');
        if ($ids->isNotEmpty()) {
            $query->whereIn('id', $ids->all());
        } else {
            $query->take(60);
        }

        $products = $query->get();
        $layout = $request->query('layout') === 'a4' ? 'a4' : 'thermal';
        $copies = max(1, min(50, (int) $request->query('copies', 1)));

        $savedDesign = BarcodeService::getDesignConfig();
        $design = [
            'width_mm' => $request->filled('width_mm') ? max(25, min(110, (int) $request->query('width_mm'))) : $savedDesign['width_mm'],
            'height_mm' => $request->filled('height_mm') ? max(15, min(160, (int) $request->query('height_mm'))) : $savedDesign['height_mm'],
            'bar_height' => $request->filled('bar_height') ? max(16, min(90, (int) $request->query('bar_height'))) : $savedDesign['bar_height'],
            'bar_width' => $request->filled('bar_width') ? round(max(0.8, min(3.0, (float) $request->query('bar_width'))), 2) : $savedDesign['bar_width'],
            'padding_mm' => $request->filled('padding_mm') ? max(1, min(12, (int) $request->query('padding_mm'))) : $savedDesign['padding_mm'],
            'font_family' => $request->filled('font_family') ? (string) $request->query('font_family') : $savedDesign['font_family'],
            'brand_text' => $request->filled('brand') ? trim((string) $request->query('brand')) : $savedDesign['brand_text'],
            'brand_size' => $request->filled('brand_size') ? max(6, min(18, (int) $request->query('brand_size'))) : $savedDesign['brand_size'],
            'title_size' => $request->filled('title_size') ? max(7, min(20, (int) $request->query('title_size'))) : $savedDesign['title_size'],
            'code_size' => $request->filled('code_size') ? max(7, min(22, (int) $request->query('code_size'))) : $savedDesign['code_size'],
            'code_spacing' => $request->filled('code_spacing') ? round(max(0, min(6, (float) $request->query('code_spacing'))), 1) : $savedDesign['code_spacing'],
            'border_style' => $request->filled('border_style') ? (string) $request->query('border_style') : $savedDesign['border_style'],
            'text_align' => $request->filled('text_align') ? (string) $request->query('text_align') : $savedDesign['text_align'],
            'show_brand' => $request->has('show_brand') ? $request->boolean('show_brand') : (bool) $savedDesign['show_brand'],
            'show_title' => $request->has('show_title') ? $request->boolean('show_title') : (bool) $savedDesign['show_title'],
            'show_code' => $request->has('show_code') ? $request->boolean('show_code') : (bool) $savedDesign['show_code'],
            'show_sku' => $request->has('show_sku') ? $request->boolean('show_sku') : (bool) $savedDesign['show_sku'],
            'show_price' => $request->has('price') ? ($request->query('price', '1') !== '0') : (bool) $savedDesign['show_price'],
        ];

        $showPrice = (bool) $design['show_price'];
        $brandLabel = $design['brand_text'];
        $customCode = trim((string) $request->query('custom_code', ''));
        $customTitle = trim((string) $request->query('custom_title', ''));

        return view('admin.products.barcodes', compact(
            'products',
            'layout',
            'copies',
            'showPrice',
            'brandLabel',
            'customCode',
            'customTitle',
            'design'
        ));
    }

    /**
     * Render a live Code 128B SVG preview for any custom barcode string & dimensions.
     */
    public function barcodePreview(Request $request, BarcodeService $barcodeService)
    {
        $code = preg_replace('/[^\x20-\x7E]/', '', trim((string) $request->query('code', ''))) ?? '';
        if ($code === '') {
            return response()->json(['svg' => '', 'code' => '']);
        }

        $barHeight = max(16, min(90, (int) $request->query('bar_height', 38)));
        $barWidth = round(max(0.8, min(3.0, (float) $request->query('bar_width', 1.5))), 2);

        return response()->json([
            'code' => $code,
            'svg' => $barcodeService->renderSvg($code, $barHeight, $barWidth, false),
        ]);
    }

    /**
     * Update a product's custom barcode (plus optional A-to-Z design style) directly from the Admin Products modal.
     */
    public function updateBarcode(Request $request, Product $product, BarcodeService $barcodeService)
    {
        $rawCode = trim((string) $request->input('barcode', ''));
        if ($rawCode === '') {
            $rawCode = BarcodeService::formatProductCode((int) $product->id);
        }

        $cleanCode = preg_replace('/[^\x20-\x7E]/', '', $rawCode) ?? '';
        $request->merge(['barcode' => $cleanCode]);

        $validated = $request->validate([
            'barcode' => 'required|string|max:64|unique:products,barcode,'.$product->id,
        ]);

        $product->update([
            'barcode' => $validated['barcode'],
        ]);

        $savedDesign = is_array($request->input('design'))
            ? BarcodeService::saveDesignConfig($request->input('design'))
            : BarcodeService::getDesignConfig();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'barcode' => $product->barcode,
                'svg' => $barcodeService->renderSvg($product->barcode, 30, 1.35, false),
                'design' => $savedDesign,
                'message' => "Barcode & design saved ({$product->barcode}).",
            ]);
        }

        return back()->with('success', "Barcode for '{$product->title}' updated to {$product->barcode}.");
    }

    /**
     * Save global system barcode prefix & sticker brand header (and optionally apply new prefix to all products).
     */
    public function saveBarcodeSettings(Request $request)
    {
        $validated = $request->validate([
            'barcode_prefix' => 'required|string|max:16|regex:/^[A-Za-z0-9\-]+$/',
            'barcode_brand_label' => 'required|string|max:60',
            'apply_to_existing' => 'nullable|boolean',
        ]);

        $prefix = strtoupper(trim($validated['barcode_prefix']));
        $brandLabel = trim($validated['barcode_brand_label']);

        Setting::set('barcode_prefix', $prefix);
        Setting::set('barcode_brand_label', $brandLabel);

        $updatedCount = 0;
        if ($request->boolean('apply_to_existing')) {
            foreach (Product::orderBy('id')->get(['id']) as $prod) {
                $newCode = BarcodeService::formatProductCode((int) $prod->id, $prefix);
                Product::where('id', $prod->id)->update(['barcode' => $newCode]);
                $updatedCount++;
            }
        }

        $msg = $updatedCount > 0
            ? "Barcode settings saved & {$updatedCount} product barcode(s) updated with prefix '{$prefix}'."
            : 'Barcode system settings saved successfully.';

        return back()->with('success', $msg);
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted successfully.');
    }
}
