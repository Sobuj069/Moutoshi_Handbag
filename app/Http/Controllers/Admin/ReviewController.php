<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use App\Services\SeoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(protected SeoService $seoService) {}

    public function index(Request $request): View
    {
        $counts = [
            'all' => ProductReview::count(),
            'pending' => ProductReview::where('is_approved', false)->count(),
            'approved' => ProductReview::where('is_approved', true)->count(),
        ];

        $status = $request->get('status', $counts['pending'] > 0 ? 'pending' : 'all');

        $query = ProductReview::with(['product', 'user', 'approver'])->latest();
        if ($status === 'pending') {
            $query->where('is_approved', false);
        } elseif ($status === 'approved') {
            $query->where('is_approved', true);
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $normalizedCode = ltrim($q, '#');
            $query->where(function ($sub) use ($q, $normalizedCode) {
                $sub->where('reviewer_name', 'like', "%{$q}%")
                    ->orWhere('reviewer_email', 'like', "%{$q}%")
                    ->orWhere('comment', 'like', "%{$q}%")
                    ->orWhereHas('product', function ($prod) use ($q, $normalizedCode) {
                        $prod->where('title', 'like', "%{$q}%")
                            ->orWhere('barcode', 'like', "%{$normalizedCode}%")
                            ->orWhere('sku', 'like', "%{$normalizedCode}%");
                    });
            });
        }

        $reviews = $query->paginate(20)->withQueryString();

        return view('admin.reviews.index', compact('reviews', 'counts', 'status'));
    }

    public function approve(ProductReview $review): RedirectResponse
    {
        $review->update([
            'is_approved' => true,
            'approved_at' => now(),
            'approved_by' => Auth::id(),
        ]);

        $this->seoService->clearCache();

        return back()->with('success', "Review by {$review->reviewer_name} approved and published on the product page.");
    }

    public function unapprove(ProductReview $review): RedirectResponse
    {
        $review->update([
            'is_approved' => false,
            'approved_at' => null,
            'approved_by' => null,
        ]);

        $this->seoService->clearCache();

        return back()->with('success', "Review by {$review->reviewer_name} moved back to pending.");
    }

    public function destroy(ProductReview $review): RedirectResponse
    {
        $review->delete();
        $this->seoService->clearCache();

        return back()->with('success', 'Review deleted successfully.');
    }
}
