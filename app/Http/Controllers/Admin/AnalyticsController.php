<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __construct(protected AnalyticsService $analyticsService) {}

    /**
     * Display storefront traffic, SEO attribution, conversion funnel, and abandoned checkouts.
     */
    public function index(Request $request): View
    {
        $range = $request->get('range', '30d');
        $days = match ($range) {
            'today' => 0,
            '7d' => 7,
            'all' => null,
            default => 30,
        };

        $report = $this->analyticsService->getReport($days);

        return view('admin.analytics.index', compact('report', 'range'));
    }

    /**
     * Permanently purge historical bot and duplicate cookie-less sessions from analytics tables.
     */
    public function cleanup(): RedirectResponse
    {
        $result = $this->analyticsService->purgeBotAndDuplicateSessions();

        if ($result['total_removed'] === 0) {
            return redirect()->back()->with('success', 'Analytics database is already clean — no bot or duplicate sessions found.');
        }

        return redirect()->back()->with(
            'success',
            "Cleaned {$result['total_removed']} junk sessions ({$result['bots_removed']} bots + {$result['duplicates_removed']} duplicates)."
        );
    }
}
