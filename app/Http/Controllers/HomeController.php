<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Services\SeoService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(protected SeoService $seoService) {}

    public function index(): View
    {
        $banners = Banner::where('is_active', true)->orderBy('sort_order')->get();
        $categories = Category::where('is_featured', true)->orderBy('sort_order')->get();

        // Just Landed / New Arrivals
        $justLanded = Product::where('is_active', true)
            ->where('is_new', true)
            ->with(['variants', 'images', 'category'])
            ->latest()
            ->take(8)
            ->get();

        // Best Sellers / Featured
        $featuredProducts = Product::where('is_active', true)
            ->where('is_featured', true)
            ->with(['variants', 'images', 'category'])
            ->take(8)
            ->get();

        // Sale Products
        $saleProducts = Product::where('is_active', true)
            ->where('is_sale', true)
            ->with(['variants', 'images', 'category'])
            ->take(8)
            ->get();

        // Custom Hoodies for Homepage Customizer Section
        $hoodieCategory = Category::where('slug', 'hoodies')->first();
        $hoodieProducts = Product::where('is_active', true)
            ->where(function ($q) use ($hoodieCategory) {
                $q->where('is_customizable', true);
                if ($hoodieCategory) {
                    $q->orWhere('category_id', $hoodieCategory->id);
                }
            })
            ->with(['variants', 'images', 'category'])
            ->orderBy('id')
            ->take(6)
            ->get();

        $announcements = [
            Setting::get('announcement_1', 'No Tricks, Just BOO-tiful Deals 👻 | Up to 75% Off'),
            Setting::get('announcement_2', 'Free Delivery on prepaid orders over ৳2,500'),
            Setting::get('announcement_3', 'Cash On Delivery Available All Over Bangladesh 🇧🇩'),
        ];

        $seo = $this->seoService->forHome(
            $featuredProducts->merge($justLanded)->unique('id'),
            $categories
        );

        return view('pages.home', compact(
            'banners',
            'categories',
            'justLanded',
            'featuredProducts',
            'saleProducts',
            'hoodieProducts',
            'announcements',
            'seo'
        ));
    }
}
