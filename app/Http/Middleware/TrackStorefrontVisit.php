<?php

namespace App\Http\Middleware;

use App\Services\AnalyticsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackStorefrontVisit
{
    public function __construct(protected AnalyticsService $analyticsService) {}

    /**
     * Record storefront page views and referral attribution.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->shouldTrack($request, $response)) {
            $this->analyticsService->recordPageView($request);
        }

        return $response;
    }

    protected function shouldTrack(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $request->ajax() || $request->expectsJson()) {
            return false;
        }

        if ($response->getStatusCode() >= 400) {
            return false;
        }

        if ($request->is('admin', 'admin/*', 'storage/*', 'webhooks/*', 'sitemap.xml', 'robots.txt', 'cart/data', 'analytics/*', 'up')) {
            return false;
        }

        return true;
    }
}
