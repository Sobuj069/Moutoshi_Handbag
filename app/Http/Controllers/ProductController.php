<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductReview;
use App\Services\AnalyticsService;
use App\Services\MetaConversionsService;
use App\Services\SeoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        protected SeoService $seoService,
        protected AnalyticsService $analyticsService,
        protected MetaConversionsService $metaCapi
    ) {}

    public function show(Request $request, string $slug): View
    {
        $product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->with(['category', 'variants', 'images', 'approvedReviews'])
            ->firstOrFail();

        $this->analyticsService->recordProductView($request, $product);
        $metaViewEventId = $this->metaCapi->sendViewContent($request, $product);

        $approvedReviews = $product->approvedReviews;
        $reviewCount = $approvedReviews->count();
        $avgRating = $reviewCount > 0 ? round((float) $approvedReviews->avg('rating'), 1) : 0.0;

        $userReview = Auth::check()
            ? ProductReview::where('product_id', $product->id)->where('user_id', Auth::id())->first()
            : null;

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

        return view('pages.product', compact(
            'product',
            'relatedProducts',
            'approvedReviews',
            'reviewCount',
            'avgRating',
            'userReview',
            'seo',
            'metaViewEventId'
        ));
    }
}
