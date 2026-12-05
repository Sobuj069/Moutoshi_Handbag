<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Services\AnalyticsService;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(protected AnalyticsService $analyticsService) {}

    public function index(): View
    {
        $totalSales = Order::where('order_status', '!=', 'cancelled')->sum('total');
        $todaySales = Order::where('order_status', '!=', 'cancelled')
            ->where('created_at', '>=', Carbon::today())
            ->sum('total');
        $weekSales = Order::where('order_status', '!=', 'cancelled')
            ->where('created_at', '>=', Carbon::now()->subDays(7))
            ->sum('total');

        $totalOrders = Order::count();
        $todayOrders = Order::where('created_at', '>=', Carbon::today())->count();
        $pendingOrders = Order::where('order_status', 'pending')->count();
        $totalProducts = Product::where('is_active', true)->count();

        $recentOrders = Order::with('items')->latest()->take(8)->get();
        $analytics = $this->analyticsService->getReport(7);

        return view('admin.dashboard', compact(
            'totalSales',
            'todaySales',
            'weekSales',
            'totalOrders',
            'todayOrders',
            'pendingOrders',
            'totalProducts',
            'recentOrders',
            'analytics'
        ));
    }
}
