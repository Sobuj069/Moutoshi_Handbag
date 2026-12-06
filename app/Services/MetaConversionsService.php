<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MetaConversionsService
{
    public function isConfigured(array $overrides = []): bool
    {
        $pixelId = trim((string) ($overrides['seo_fb_pixel_id'] ?? Setting::get('seo_fb_pixel_id', '')));
        $accessToken = trim((string) ($overrides['meta_capi_access_token'] ?? Setting::get('meta_capi_access_token', '')));

        return $pixelId !== '' && $accessToken !== '';
    }

    public function generateEventId(string $prefix = 'evt'): string
    {
        return $prefix.'_'.Str::lower(Str::random(16));
    }

    public function sendViewContent(Request $request, Product $product, ?string $eventId = null): ?string
    {
        $eventId ??= $this->generateEventId('vc');

        $this->dispatchEvent($request, 'ViewContent', $eventId, [
            'content_ids' => [(string) $product->id],
            'content_name' => $product->title,
            'content_type' => 'product',
            'currency' => 'BDT',
            'value' => (float) $product->price,
        ]);

        return $eventId;
    }

    public function sendAddToCart(Request $request, Product $product, int $quantity, ?string $eventId = null): ?string
    {
        $eventId ??= $this->generateEventId('atc');

        $this->dispatchEvent($request, 'AddToCart', $eventId, [
            'content_ids' => [(string) $product->id],
            'content_name' => $product->title,
            'content_type' => 'product',
            'currency' => 'BDT',
            'value' => round((float) $product->price * $quantity, 2),
            'num_items' => $quantity,
        ], [
            'phone' => (string) session('customer_phone', ''),
        ]);

        return $eventId;
    }

    /**
     * @param  array<int|string, array<string, mixed>>  $cart
     */
    public function sendInitiateCheckout(Request $request, array $cart, float $subtotal, ?string $eventId = null): ?string
    {
        $eventId ??= $this->generateEventId('ic');

        $contentIds = collect($cart)
            ->pluck('product_id')
            ->filter()
            ->map(fn ($id): string => (string) $id)
            ->values()
            ->all();

        $numItems = (int) collect($cart)->sum(fn (array $item): int => (int) ($item['quantity'] ?? 1));

        $this->dispatchEvent($request, 'InitiateCheckout', $eventId, [
            'content_ids' => $contentIds,
            'content_type' => 'product',
            'currency' => 'BDT',
            'value' => round($subtotal, 2),
            'num_items' => max(1, $numItems),
        ], [
            'phone' => (string) session('customer_phone', ''),
        ]);

        return $eventId;
    }

    public function sendPurchase(Request $request, Order $order, ?string $eventId = null): ?string
    {
        $eventId ??= $this->generateEventId('pur');
        $order->loadMissing('items');

        $contentIds = $order->items
            ->pluck('product_id')
            ->filter()
            ->map(fn ($id): string => (string) $id)
            ->values()
            ->all();

        $numItems = (int) $order->items->sum('quantity');

        $this->dispatchEvent($request, 'Purchase', $eventId, [
            'content_ids' => $contentIds,
            'content_type' => 'product',
            'currency' => 'BDT',
            'value' => round((float) $order->total, 2),
            'num_items' => max(1, $numItems),
            'order_id' => $order->order_number,
        ], [
            'email' => (string) ($order->customer_email ?? ''),
            'phone' => (string) ($order->customer_phone ?? ''),
            'name' => (string) ($order->customer_name ?? ''),
        ]);

        return $eventId;
    }

    /**
     * Send a test server-side event from Admin Settings and return detailed status.
     *
     * @param  array<string, mixed>  $overrides
     * @return array{success: bool, message: string}
     */
    public function testConnection(Request $request, array $overrides = []): array
    {
        if (! $this->isConfigured($overrides)) {
            return [
                'success' => false,
                'message' => 'Please enter both Meta Pixel ID and Conversions API Access Token before testing.',
            ];
        }

        $eventId = $this->generateEventId('test');

        return $this->dispatchEvent($request, 'PageView', $eventId, [
            'currency' => 'BDT',
            'value' => 0,
        ], [], $overrides);
    }

    /**
     * Dispatch a Meta Conversions API v21.0 event over IPv4 HTTPS.
     *
     * @param  array<string, mixed>  $customData
     * @param  array<string, string>  $customer
     * @param  array<string, mixed>  $overrides
     * @return array{success: bool, message: string}
     */
    protected function dispatchEvent(
        Request $request,
        string $eventName,
        string $eventId,
        array $customData = [],
        array $customer = [],
        array $overrides = []
    ): array {
        if (! $this->isConfigured($overrides)) {
            return ['success' => false, 'message' => 'Meta CAPI is not configured.'];
        }

        $pixelId = trim((string) ($overrides['seo_fb_pixel_id'] ?? Setting::get('seo_fb_pixel_id', '')));
        $accessToken = trim((string) ($overrides['meta_capi_access_token'] ?? Setting::get('meta_capi_access_token', '')));
        $testCode = trim((string) ($overrides['meta_capi_test_event_code'] ?? Setting::get('meta_capi_test_event_code', '')));

        $userData = [
            'client_ip_address' => (string) $request->ip(),
            'client_user_agent' => (string) $request->userAgent(),
        ];

        $fbp = $request->cookie('_fbp');
        $fbc = $request->cookie('_fbc');
        if (is_string($fbp) && $fbp !== '') {
            $userData['fbp'] = $fbp;
        }
        if (is_string($fbc) && $fbc !== '') {
            $userData['fbc'] = $fbc;
        }

        if (! empty($customer['email'])) {
            $userData['em'] = [hash('sha256', strtolower(trim($customer['email'])))];
        }
        if (! empty($customer['phone'])) {
            $digits = preg_replace('/\D+/', '', $customer['phone']) ?? '';
            if (str_starts_with($digits, '01') && strlen($digits) === 11) {
                $digits = '88'.$digits;
            }
            if ($digits !== '') {
                $userData['ph'] = [hash('sha256', $digits)];
            }
        }
        if (! empty($customer['name'])) {
            $firstName = strtolower(trim(explode(' ', trim($customer['name']))[0] ?? ''));
            if ($firstName !== '') {
                $userData['fn'] = [hash('sha256', $firstName)];
            }
        }

        $payload = [
            'data' => [[
                'event_name' => $eventName,
                'event_time' => time(),
                'event_id' => $eventId,
                'action_source' => 'website',
                'event_source_url' => $request->fullUrl(),
                'user_data' => $userData,
                'custom_data' => $customData,
            ]],
        ];

        if ($testCode !== '') {
            $payload['test_event_code'] = $testCode;
        }

        try {
            $response = Http::timeout(8)
                ->withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
                ->post("https://graph.facebook.com/v21.0/{$pixelId}/events?access_token=".urlencode($accessToken), $payload);

            if ($response->successful()) {
                $received = $response->json('events_received', 1);

                return [
                    'success' => true,
                    'message' => "Meta CAPI \"{$eventName}\" event sent! (events_received: {$received})",
                ];
            }

            $err = $response->json('error.message') ?? $response->body();

            return [
                'success' => false,
                'message' => "Meta CAPI HTTP {$response->status()}: {$err}",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Meta CAPI request failed: '.$e->getMessage(),
            ];
        }
    }
}
