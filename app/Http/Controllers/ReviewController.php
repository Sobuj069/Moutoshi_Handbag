<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    /**
     * Store a verified customer's product review (held pending until Admin approves).
     */
    public function store(Request $request, string $slug): RedirectResponse
    {
        $product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $user = Auth::user();
        if (! $user) {
            return redirect()
                ->route('customer.login', ['redirect' => '/products/'.$product->slug.'#reviews'])
                ->with('error', 'Please sign in with your Gmail verification code to submit a product review.');
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:160',
            'comment' => 'required|string|min:5|max:1500',
        ]);

        ProductReview::updateOrCreate(
            [
                'product_id' => $product->id,
                'user_id' => $user->id,
            ],
            [
                'reviewer_name' => $user->name,
                'reviewer_email' => $user->email,
                'rating' => (int) $validated['rating'],
                'title' => isset($validated['title']) ? trim((string) $validated['title']) : null,
                'comment' => trim($validated['comment']),
                'is_approved' => false,
                'approved_at' => null,
                'approved_by' => null,
            ]
        );

        return redirect()
            ->to(route('product.show', $product->slug).'#reviews')
            ->with('success', 'Thank you! Your review has been submitted and will appear on this product once approved by admin.');
    }
}
