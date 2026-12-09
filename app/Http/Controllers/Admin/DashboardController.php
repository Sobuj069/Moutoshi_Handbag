<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Services\AnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(protected AnalyticsService $analyticsService) {}

    public function index(Request $request): View
    {
        $range = $request->get('range', '7d');
        $days = $range === '30d' ? 30 : 7;

        $nonCancelledQuery = Order::where('order_status', '!=', 'cancelled');
        $totalSales = (float) (clone $nonCancelledQuery)->sum('total');
        $nonCancelledCount = (clone $nonCancelledQuery)->count();
        $avgOrderValue = $nonCancelledCount > 0 ? round($totalSales / $nonCancelledCount, 0) : 0.0;

        $todaySales = (float) Order::where('order_status', '!=', 'cancelled')
            ->where('created_at', '>=', Carbon::today())
            ->sum('total');
        $periodSales = (float) Order::where('order_status', '!=', 'cancelled')
            ->where('created_at', '>=', Carbon::now()->subDays($days))
            ->sum('total');

        $totalOrders = Order::count();
        $todayOrders = Order::where('created_at', '>=', Carbon::today())->count();
        $pendingOrders = Order::where('order_status', 'pending')->count();
        $deliveredOrders = Order::where('order_status', 'delivered')->count();

        $totalProducts = Product::where('is_active', true)->count();
        $lowStockProducts = Product::where('is_active', true)->where('stock', '<=', 5)->count();

        // Order Status Distribution for Doughnut Chart
        $statusCountsRaw = Order::select('order_status', DB::raw('COUNT(*) as total'))
            ->groupBy('order_status')
            ->pluck('total', 'order_status')
            ->toArray();

        $orderStatusChart = [
            'labels' => ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'],
            'values' => [
                (int) ($statusCountsRaw['pending'] ?? 0),
                (int) ($statusCountsRaw['processing'] ?? 0),
                (int) ($statusCountsRaw['shipped'] ?? 0),
                (int) ($statusCountsRaw['delivered'] ?? 0),
                (int) ($statusCountsRaw['cancelled'] ?? 0),
            ],
            'colors' => ['#f59e0b', '#3b82f6', '#8b5cf6', '#10b981', '#ef4444'],
        ];

        // Top Bag Categories by Active Products for Bar Chart
        $topCategories = Category::withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderByDesc('products_count')
            ->take(6)
            ->get();

        $categoryChart = [
            'labels' => $topCategories->pluck('name')->values()->all(),
            'values' => $topCategories->pluck('products_count')->map(fn ($v): int => (int) $v)->values()->all(),
        ];

        $recentOrders = Order::with('items')->latest()->take(8)->get();
        $analytics = $this->analyticsService->getReport($days);

        return view('admin.dashboard', compact(
            'range',
            'days',
            'totalSales',
            'todaySales',
            'periodSales',
            'avgOrderValue',
            'totalOrders',
            'todayOrders',
            'pendingOrders',
            'deliveredOrders',
            'totalProducts',
            'lowStockProducts',
            'orderStatusChart',
            'categoryChart',
            'recentOrders',
            'analytics'
        ));
    }

    /**
     * Global Admin barcode scanner lookup: jump straight to matching Order (by invoice ID) or Product (by barcode/SKU).
     */
    public function barcodeLookup(Request $request): RedirectResponse
    {
        $raw = trim((string) $request->query('code', ''));
        $code = ltrim($raw, '#');

        if ($code === '') {
            return redirect()->back()->with('error', 'Please enter or scan a barcode / Invoice ID.');
        }

        if ($order = Order::where('order_number', $code)->first()) {
            return redirect()->route('admin.orders.show', $order->id);
        }

        if ($product = Product::where('barcode', $code)->orWhere('sku', $code)->first()) {
            return redirect()->route('admin.products.edit', $product->id);
        }

        if (Order::where('order_number', 'like', "%{$code}%")->orWhere('consignment_id', 'like', "%{$code}%")->exists()) {
            return redirect()->route('admin.orders.index', ['q' => $code]);
        }

        if (Product::where('barcode', 'like', "%{$code}%")->orWhere('sku', 'like', "%{$code}%")->orWhere('title', 'like', "%{$raw}%")->exists()) {
            return redirect()->route('admin.products.index', ['q' => $code]);
        }

        return redirect()->back()->with('error', "No order or product matched barcode '{$raw}'.");
    }
}
