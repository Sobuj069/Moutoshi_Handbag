<?php

namespace App\Http\Controllers;

use App\Services\SeoService;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function __construct(protected SeoService $seoService) {}

    /**
     * Return all editorial journal articles for storefront and sitemap.
     *
     * @return array<int, array<string, string>>
     */
    public static function getArticles(): array
    {
        return [
            [
                'title' => 'Best Canvas Tote Bags in Bangladesh 2026: University, Office & Daily Guide',
                'slug' => 'best-canvas-tote-bags-in-bangladesh',
                'category' => 'BUYING GUIDE',
                'date' => 'November 18, 2026',
                'read_time' => '5 min read',
                'image' => 'assets/images/bags/moutoshi-bag-02.jpg',
                'keywords' => 'tote bag, canvas tote bag bangladesh, tote bag price in bd, university tote bag, embroidered tote bag, moutoshi handbag',
                'excerpt' => 'Looking for the best canvas tote bag in Bangladesh? Compare heavy-duty cotton canvas, multi-pocket university totes, and embroidered bags with nationwide Cash on Delivery.',
                'content' => '<p class="lead">Whether you are heading to university in Dhaka, commuting to the office, or stepping out for a weekend hangout, a well-crafted canvas tote bag is the ultimate everyday essential in Bangladesh.</p>
                <h3>1. Why Heavy-Duty Washable Canvas Wins</h3>
                <p>Unlike thin synthetic bags that peel in humid weather, heavy unbleached cotton canvas stays breathable, holds laptops and heavy textbooks without sagging, and washes clean effortlessly.</p>
                <h3>2. Multi-Pocket Utility for Organized Days</h3>
                <p>If you carry a 15-inch laptop, power bank, water bottle, and keys, choose a multi-pocket tote bag with zippered closure and dedicated front slots so nothing gets lost inside.</p>
                <h3>3. Hand-Embroidered Aesthetic Totes</h3>
                <p>Botanical wildflower embroidery transforms a simple daily shopper into a statement piece that pairs seamlessly with kurtis, denim, or tailored blazers.</p>',
            ],
            [
                'title' => 'How to Style Structured Tote Bags for Corporate & Everyday Looks',
                'slug' => 'how-to-style-structured-tote-bags',
                'category' => 'STYLE GUIDE',
                'date' => 'October 10, 2026',
                'read_time' => '4 min read',
                'image' => 'assets/images/bags/moutoshi-bag-05.jpg',
                'keywords' => 'structured tote bag, office bag for women bangladesh, corporate handbag styling, tote bag dhaka',
                'excerpt' => 'From corporate boardroom meetings to relaxed weekend café dates, discover how to pair structured tote bags with tailored blazers and everyday outfits.',
                'content' => '<p class="lead">A structured tote bag isn’t just an accessory — it’s a statement of confidence and practicality. In Bangladesh, modern workwear blends effortless utility with clean minimalism.</p>
                <h3>1. The Monochromatic Corporate Look</h3>
                <p>Pairing a black or mocha structured tote with crisp neutral trousers and a tailored blazer elevates your silhouette. Spacious interior compartments keep your tablet, planner, and essentials tidy.</p>
                <h3>2. Off-Duty Weekend Chic</h3>
                <p>Swap the blazer for a relaxed cotton shirt or denim jacket. A mid-size canvas or shoulder tote accommodates your daily essentials without feeling bulky.</p>
                <h3>3. Caring for Your Bag in Bangladesh’s Climate</h3>
                <p>Store your tote in a breathable space away from damp corners during monsoon season, and wipe clean with a soft cloth after rain exposure.</p>',
            ],
            [
                'title' => 'Campus to Weekend: Choosing the Right Shoulder & Crossbody Bag',
                'slug' => 'choosing-right-shoulder-crossbody-bag',
                'category' => 'TREND REPORT',
                'date' => 'September 28, 2026',
                'read_time' => '3 min read',
                'image' => 'assets/images/bags/moutoshi-bag-06.jpg',
                'keywords' => 'shoulder bag bangladesh, crossbody bag ladies bd, college bag for girls, moutoshi handbag',
                'excerpt' => 'Learn when to pick a wide-strap shoulder tote versus a hands-free crossbody side bag for university classes, commuting, and travel.',
                'content' => '<p class="lead">Choosing between a shoulder bag and a crossbody bag comes down to what you carry and how far you commute.</p>
                <p>Wide-strap canvas shoulder bags distribute notebook and laptop weight comfortably across your shoulder, making them ideal for campus and office days.</p>
                <p>Crossbody bags keep both hands free while navigating city transit or shopping, while keeping your phone, wallet, and keys secure right at your side.</p>',
            ],
        ];
    }

    public function index(): View
    {
        $articles = self::getArticles();
        $settings = $this->seoService->getSettings();
        $seo = $this->seoService->forPage(
            'Bag Talks, Tote Bag Guides & Style Stories | '.$settings['seo_title_suffix'],
            'Explore tote bag buying guides, ladies handbag care tips, and fashion stories from Moutoshi Handbag Bangladesh.',
            'tote bag guide bangladesh, handbag blog bd, canvas bag care, moutoshi handbag',
            'index, follow',
            'Blog',
            route('blog.index')
        );

        return view('pages.blog-index', compact('articles', 'seo'));
    }

    public function show(string $slug): View
    {
        $articles = collect(self::getArticles());
        $article = $articles->firstWhere('slug', $slug);
        if (! $article) {
            abort(404);
        }

        $related = $articles->where('slug', '!=', $slug)->take(2);
        $seo = $this->seoService->forArticle($article);

        return view('pages.blog-show', compact('article', 'related', 'seo'));
    }
}
