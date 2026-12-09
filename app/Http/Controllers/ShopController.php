<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\SeoService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function __construct(protected SeoService $seoService) {}

    public function index(Request $request, ?string $categorySlug = null): View
    {
        $currentCategory = null;
        $query = Product::where('is_active', true)->with(['category', 'variants', 'images']);

        if ($categorySlug && $categorySlug !== 'all') {
            $currentCategory = Category::where('slug', $categorySlug)->firstOrFail();
            $query->where('category_id', $currentCategory->id);
        }

        // Search query (supports title, description, keywords, SKU, and barcode)
        if ($request->filled('q')) {
            $search = trim((string) $request->q);
            $normalizedCode = ltrim($search, '#');
            $query->where(function ($q) use ($search, $normalizedCode) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%")
                    ->orWhere('meta_keywords', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$normalizedCode}%")
                    ->orWhere('barcode', 'like', "%{$normalizedCode}%");
            });
        }

        // Sorting
        $sort = $request->get('sort', 'featured');
        match ($sort) {
            'price-asc' => $query->orderBy('price', 'asc'),
            'price-desc' => $query->orderBy('price', 'desc'),
            'newest' => $query->latest(),
            'best-selling' => $query->where('is_featured', true)->latest(),
            default => $query->orderBy('is_featured', 'desc')->latest(),
        };

        $products = $query->paginate(12)->withQueryString();
        $categories = Category::orderBy('name')->get();

        $seo = $this->seoService->forCollection(
            $currentCategory,
            $request->input('q'),
            $sort,
            (int) $request->get('page', 1),
            $products
        );

        return view('pages.collection', compact('products', 'categories', 'currentCategory', 'sort', 'seo'));
    }
}
