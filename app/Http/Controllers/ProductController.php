<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\SeoService;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(protected SeoService $seoService) {}

    public function show(string $slug): View
    {
        $product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->with(['category', 'variants', 'images'])
            ->firstOrFail();

        $relatedProducts = Product::where('is_active', true)
            ->where('id', '!=', $product->id)
            ->where('category_id', $product->category_id)
            ->with(['variants', 'images', 'category'])
            ->take(4)
            ->get();

        if ($relatedProducts->isEmpty()) {
            $relatedProducts = Product::where('is_active', true)
                ->where('id', '!=', $product->id)
                ->with(['variants', 'images', 'category'])
                ->take(4)
                ->get();
        }

        $seo = $this->seoService->forProduct($product);

        return view('pages.product', compact('product', 'relatedProducts', 'seo'));
    }
}
