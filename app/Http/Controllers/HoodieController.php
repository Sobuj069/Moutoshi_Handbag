<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\CustomHoodieHelper;
use Illuminate\View\View;

class HoodieController extends Controller
{
    public function index(): View
    {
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
            ->get();

        $studioConfig = CustomHoodieHelper::studioConfig();

        $seo = [
            'title' => 'Custom Name Hoodies Studio Bangladesh | Design Your Own Hoodie — Moutoshi',
            'description' => 'Design your own custom hoodie online in Bangladesh. Type your name or favorite word in English or Bangla, preview live on Jet Black, Cream, Charcoal, Navy, Olive or Maroon fleece hoodies, and order with Cash on Delivery.',
            'keywords' => 'custom hoodie bangladesh, custom name hoodie dhaka, personalized hoodie online bd, design your own hoodie, moutoshi hoodie',
            'canonical' => route('hoodies.studio'),
            'og_type' => 'website',
        ];

        return view('pages.custom-hoodies', compact('hoodieProducts', 'hoodieCategory', 'studioConfig', 'seo'));
    }
}
