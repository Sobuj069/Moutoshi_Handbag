<?php

namespace App\Http\Middleware;

use App\Services\AnalyticsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        // Skip logged-in store admins browsing/testing the storefront
        if (Auth::check() && Auth::user()?->is_admin) {
            return false;
        }

        // Only count successful 2xx responses (ignore 3xx redirects and 4xx/5xx errors)
        $status = $response->getStatusCode();
        if ($status < 200 || $status >= 300) {
            return false;
        }

        // Ignore browser speculative prefetch / prerender / link preview requests
        foreach (['Sec-Purpose', 'Purpose', 'X-Purpose', 'X-Moz'] as $header) {
            $val = strtolower((string) $request->headers->get($header, ''));
            if ($val !== '' && (str_contains($val, 'prefetch') || str_contains($val, 'prerender') || str_contains($val, 'preview'))) {
                return false;
            }
        }

        // Ignore non-HTML responses (images, JSON, XML, CSS, JS, etc.)
        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        if ($contentType !== '' && ! str_contains($contentType, 'text/html')) {
            return false;
        }

        if ($request->is('admin', 'admin/*', 'storage/*', 'uploads/*', 'assets/*', 'build/*', 'webhooks/*', 'invoice/*', 'sitemap.xml', 'robots.txt', 'favicon.ico', 'cart/data', 'analytics/*', 'up')) {
            return false;
        }

        // Ignore direct requests to static file extensions
        if (preg_match('/\.(png|jpe?g|gif|webp|svg|ico|css|js|map|woff2?|ttf|eot|mp4|webm|xml|txt|json|pdf|zip)$/i', $request->path())) {
            return false;
        }

        return true;
    }
}
