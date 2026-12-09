<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FraudCheckerService
{
    protected string $bdCourierEndpoint = 'https://api.bdcourier.com/courier-check';

    protected string $steadfastFraudEndpoint = 'https://portal.packzy.com/api/v1/fraud_check/';

    protected string $pathaoLoginEndpoint = 'https://merchant.pathao.com/api/v1/login';

    protected string $pathaoSuccessEndpoint = 'https://merchant.pathao.com/api/v1/user/success';

    protected string $fraudBdEndpoint = 'https://fraudbd.com/api/check-courier-info';

    public function __construct(protected ?PathaoService $pathaoService = null)
    {
        $this->pathaoService ??= app(PathaoService::class);
    }

    /**
     * Normalize Bangladeshi mobile number into 11-digit 01XXXXXXXXX format.
     */
    public function normalizePhone(string $phone): string
    {
        $ascii = strtr(trim($phone), [
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        ]);

        $digits = preg_replace('/\D+/', '', $ascii) ?? '';

        if (str_starts_with($digits, '8801') && strlen($digits) === 13) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '1') && strlen($digits) === 10) {
            $digits = '0'.$digits;
        }

        return $digits;
    }

    public function isValidBdPhone(string $normalizedPhone): bool
    {
        return (bool) preg_match('/^01[3-9]\d{8}$/', $normalizedPhone);
    }

    /**
     * Run local store history + direct Pathao/Steadfast + optional aggregator fraud check.
     *
     * @param  array<string, mixed>|null  $overrides
     */
    public function check(string $rawPhone, bool $fresh = false, ?string $overrideApiKey = null, ?array $overrides = null): array
    {
        $phone = $this->normalizePhone($rawPhone);
        $validFormat = $this->isValidBdPhone($phone);

        if (! $validFormat) {
            return [
                'success' => false,
                'phone' => $phone ?: $rawPhone,
                'valid_format' => false,
                'risk_level' => 'invalid',
                'risk_label' => 'INVALID PHONE NUMBER',
                'risk_badge_class' => 'bg-red-100 text-red-800 border-red-300',
                'message' => 'Invalid Bangladeshi phone format (expected 11 digits starting with 013-019).',
                'local' => null,
                'courier_api' => ['configured' => false, 'success' => false, 'couriers' => [], 'sources' => []],
                'flags' => ['Phone number format is invalid for BD couriers.'],
            ];
        }

        $localStats = $this->analyzeLocalOrders($phone);
        $opts = $overrides ?? [];

        $bdCourierKey = trim((string) ($overrideApiKey ?? $opts['bdcourier_api_key'] ?? Setting::get('bdcourier_api_key', '')));
        $fraudBdKey = trim((string) ($opts['fraudbd_api_key'] ?? Setting::get('fraudbd_api_key', '')));
        $steadfastKey = trim((string) ($opts['steadfast_api_key'] ?? Setting::get('steadfast_api_key', '')));
        $steadfastSecret = trim((string) ($opts['steadfast_secret_key'] ?? Setting::get('steadfast_secret_key', '')));
        $pathaoEmail = trim((string) ($opts['pathao_client_email'] ?? Setting::get('pathao_client_email', '')));
        $pathaoPassword = trim((string) ($opts['pathao_client_password'] ?? Setting::get('pathao_client_password', '')));
        $pathaoFraudEnabled = (string) ($opts['pathao_fraud_check_enabled'] ?? Setting::get('pathao_fraud_check_enabled', '1')) === '1';

        $courierMap = [];
        $sources = [];
        $anyConfigured = false;
        $anySuccess = false;
        $apiRiskLevel = null;

        // 1. Direct Pathao Merchant Success Check (using Pathao Merchant email/password or API credentials)
        if ($pathaoFraudEnabled && $pathaoEmail !== '' && $pathaoPassword !== '') {
            $anyConfigured = true;
            $pathaoRes = $this->queryPathaoSuccess($phone, $pathaoEmail, $pathaoPassword, $fresh);
            $sources[] = [
                'provider' => 'Pathao Direct',
                'success' => $pathaoRes['success'],
                'message' => $pathaoRes['message'],
            ];
            if ($pathaoRes['success'] && ! empty($pathaoRes['stats'])) {
                $anySuccess = true;
                $courierMap['pathao'] = $pathaoRes['stats'];
            }
        }

        // 2. Direct Steadfast Fraud Check API (portal.packzy.com/api/v1/fraud_check/{phone})
        if ($steadfastKey !== '' && $steadfastSecret !== '') {
            $anyConfigured = true;
            $sfRes = $this->querySteadfast($phone, $steadfastKey, $steadfastSecret, $fresh);
            $sources[] = [
                'provider' => 'Steadfast Direct',
                'success' => $sfRes['success'],
                'message' => $sfRes['message'],
            ];
            if ($sfRes['success'] && ! empty($sfRes['stats'])) {
                $anySuccess = true;
                $courierMap['steadfast'] = $sfRes['stats'];
            }
        }

        // 3. Optional FraudBD Cross-Courier API
        if ($fraudBdKey !== '') {
            $anyConfigured = true;
            $fbRes = $this->queryFraudBd($phone, $fraudBdKey, $fresh);
            $sources[] = [
                'provider' => 'FraudBD',
                'success' => $fbRes['success'],
                'message' => $fbRes['message'],
            ];
            if ($fbRes['success']) {
                $anySuccess = true;
                $apiRiskLevel ??= $fbRes['api_risk_level'] ?? null;
                foreach ($fbRes['couriers'] as $c) {
                    $key = strtolower((string) $c['name']);
                    if (! isset($courierMap[$key])) {
                        $courierMap[$key] = $c;
                    }
                }
            }
        }

        // 4. Optional BD Courier Cross-Courier API
        if ($bdCourierKey !== '') {
            $anyConfigured = true;
            $bdcRes = $this->queryBdCourier($phone, $bdCourierKey, $fresh);
            $sources[] = [
                'provider' => 'BD Courier',
                'success' => $bdcRes['success'],
                'message' => $bdcRes['message'],
            ];
            if ($bdcRes['success']) {
                $anySuccess = true;
                $apiRiskLevel ??= $bdcRes['api_risk_level'] ?? null;
                foreach ($bdcRes['couriers'] as $c) {
                    $key = strtolower((string) $c['name']);
                    if (! isset($courierMap[$key])) {
                        $courierMap[$key] = $c;
                    }
                }
            }
        }

        $mergedCouriers = array_values($courierMap);
        $totalParcels = array_sum(array_column($mergedCouriers, 'total'));
        $delivered = array_sum(array_column($mergedCouriers, 'delivered'));
        $cancelled = array_sum(array_column($mergedCouriers, 'cancelled'));
        $resolved = $delivered + $cancelled;
        $ratio = $resolved > 0
            ? round(($delivered / $resolved) * 100, 1)
            : ($totalParcels > 0 ? round(($delivered / $totalParcels) * 100, 1) : null);

        $sourceSummary = ! $anyConfigured
            ? 'No courier fraud API configured (using Moutoshi store history only). Connect Pathao/Steadfast keys in Admin → Settings.'
            : collect($sources)->map(fn (array $s): string => $s['provider'].': '.($s['success'] ? 'OK' : $s['message']))->implode(' | ');

        $courierApi = [
            'configured' => $anyConfigured,
            'success' => $anySuccess,
            'total_parcels' => $totalParcels,
            'delivered' => $delivered,
            'cancelled' => $cancelled,
            'success_ratio' => $ratio,
            'api_risk_level' => $apiRiskLevel,
            'couriers' => $mergedCouriers,
            'sources' => $sources,
            'message' => $sourceSummary,
        ];

        $assessment = $this->assessOverallRisk($localStats, $courierApi);

        return [
            'success' => true,
            'phone' => $phone,
            'valid_format' => true,
            'risk_level' => $assessment['risk_level'],
            'risk_label' => $assessment['risk_label'],
            'risk_badge_class' => $assessment['risk_badge_class'],
            'summary_ratio' => $assessment['summary_ratio'],
            'message' => $assessment['message'],
            'flags' => $assessment['flags'],
            'local' => $localStats,
            'courier_api' => $courierApi,
            'checked_at' => now()->format('M d, Y h:i A'),
        ];
    }

    /**
     * Query Pathao Merchant Success/Fraud Check API directly (merchant.pathao.com/api/v1/user/success).
     *
     * @return array{success: bool, message: string, stats?: array<string, mixed>}
     */
    protected function queryPathaoSuccess(string $phone, string $email, string $password, bool $fresh = false): array
    {
        $cacheKey = 'pathao_fraud_'.md5($phone);
        if (! $fresh && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            $tokenCacheKey = 'pathao_merchant_portal_token_'.md5($email);
            $token = $fresh ? null : Cache::get($tokenCacheKey);

            if (! $token) {
                $loginResp = Http::timeout(10)
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->acceptJson()
                    ->asJson()
                    ->post($this->pathaoLoginEndpoint, [
                        'username' => $email,
                        'password' => $password,
                    ]);

                if ($loginResp->successful()) {
                    $token = $loginResp->json('access_token')
                        ?? $loginResp->json('token')
                        ?? $loginResp->json('data.token');
                    if (is_string($token) && $token !== '') {
                        Cache::put($tokenCacheKey, $token, now()->addMinutes(45));
                    }
                }
            }

            if (! $token) {
                $token = $this->pathaoService->issueToken();
            }

            if (! $token) {
                return [
                    'success' => false,
                    'message' => 'Pathao login/token failed (verify Pathao Merchant Email & Password).',
                ];
            }

            $resp = Http::timeout(12)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->withToken($token)
                ->acceptJson()
                ->asJson()
                ->post($this->pathaoSuccessEndpoint, [
                    'phone' => $phone,
                ]);

            if (! $resp->successful() || ! is_array($resp->json())) {
                $msg = is_array($resp->json()) ? ($resp->json('message') ?? "HTTP {$resp->status()}") : "HTTP {$resp->status()}";

                return [
                    'success' => false,
                    'message' => "Pathao HTTP {$resp->status()}: {$msg}",
                ];
            }

            $json = $resp->json();
            $customer = is_array($json['data']['customer'] ?? null)
                ? $json['data']['customer']
                : (is_array($json['data'] ?? null) ? $json['data'] : $json);

            $total = (int) ($customer['total_delivery'] ?? $customer['total_parcel'] ?? $customer['total'] ?? 0);
            $delivered = (int) ($customer['successful_delivery'] ?? $customer['success_delivery'] ?? $customer['delivered'] ?? 0);
            $cancelled = (int) ($customer['cancelled_delivery'] ?? max(0, $total - $delivered));
            $rating = (string) ($customer['customer_rating'] ?? $json['data']['user_success'] ?? '');

            $ratio = $total > 0 ? round(($delivered / $total) * 100, 1) : 0.0;

            $result = [
                'success' => true,
                'message' => 'Pathao customer delivery history fetched.',
                'stats' => [
                    'name' => 'Pathao',
                    'total' => $total,
                    'delivered' => $delivered,
                    'cancelled' => $cancelled,
                    'ratio' => $ratio,
                    'rating' => $rating !== '' ? str_replace('_', ' ', ucfirst($rating)) : null,
                ],
            ];

            Cache::put($cacheKey, $result, now()->addMinutes(15));

            return $result;
        } catch (\Throwable $e) {
            Log::warning("Pathao fraud check exception for {$phone}: ".$e->getMessage());

            return [
                'success' => false,
                'message' => 'Pathao check failed: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Query Steadfast Direct Fraud Check API (portal.packzy.com/api/v1/fraud_check/{phone}).
     *
     * @return array{success: bool, message: string, stats?: array<string, mixed>}
     */
    protected function querySteadfast(string $phone, string $apiKey, string $secretKey, bool $fresh = false): array
    {
        $cacheKey = 'steadfast_fraud_'.md5($phone);
        if (! $fresh && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            $resp = Http::timeout(12)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->withHeaders([
                    'Api-Key' => $apiKey,
                    'Secret-Key' => $secretKey,
                    'Content-Type' => 'application/json',
                ])
                ->acceptJson()
                ->get($this->steadfastFraudEndpoint.urlencode($phone));

            $json = $resp->json();
            if (! $resp->successful() || ! is_array($json)) {
                $msg = is_array($json) ? ($json['message'] ?? "HTTP {$resp->status()}") : "HTTP {$resp->status()}";

                return [
                    'success' => false,
                    'message' => "Steadfast HTTP {$resp->status()}: {$msg}",
                ];
            }

            $data = is_array($json['data'] ?? null) ? $json['data'] : $json;
            $total = (int) ($data['total_parcels'] ?? $data['total_parcel'] ?? 0);
            $delivered = (int) ($data['total_delivered'] ?? $data['delivered'] ?? 0);
            $cancelled = (int) ($data['total_cancelled'] ?? $data['total_returned'] ?? $data['cancelled'] ?? 0);

            if ($total === 0 && ($delivered > 0 || $cancelled > 0)) {
                $total = $delivered + $cancelled;
            }

            $resolved = $delivered + $cancelled;
            $ratio = $resolved > 0
                ? round(($delivered / $resolved) * 100, 1)
                : ($total > 0 ? round(($delivered / $total) * 100, 1) : 0.0);

            $result = [
                'success' => true,
                'message' => 'Steadfast delivery history fetched.',
                'stats' => [
                    'name' => 'Steadfast',
                    'total' => $total,
                    'delivered' => $delivered,
                    'cancelled' => $cancelled,
                    'ratio' => $ratio,
                ],
            ];

            Cache::put($cacheKey, $result, now()->addMinutes(15));

            return $result;
        } catch (\Throwable $e) {
            Log::warning("Steadfast fraud check exception for {$phone}: ".$e->getMessage());

            return [
                'success' => false,
                'message' => 'Steadfast API error: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Query FraudBD API (fraudbd.com/api/check-courier-info) for multi-courier history.
     *
     * @return array{configured: bool, success: bool, message: string, couriers: array<int, array<string, mixed>>, api_risk_level?: string|null}
     */
    protected function queryFraudBd(string $phone, string $apiKey, bool $fresh = false): array
    {
        $cacheKey = 'fraudbd_check_'.md5($phone);
        if (! $fresh && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            $resp = Http::timeout(12)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->withHeaders([
                    'api_key' => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->acceptJson()
                ->asJson()
                ->post($this->fraudBdEndpoint, [
                    'phone_number' => $phone,
                ]);

            $json = $resp->json();
            if (! $resp->successful() || ! is_array($json)) {
                $msg = is_array($json) ? ($json['message'] ?? "HTTP {$resp->status()}") : "HTTP {$resp->status()}";

                return [
                    'configured' => true,
                    'success' => false,
                    'message' => "FraudBD HTTP {$resp->status()}: {$msg}",
                    'couriers' => [],
                ];
            }

            $parsed = $this->parseBdCourierPayload($json);
            $parsed['message'] = 'FraudBD cross-network history retrieved.';
            Cache::put($cacheKey, $parsed, now()->addMinutes(15));

            return $parsed;
        } catch (\Throwable $e) {
            return [
                'configured' => true,
                'success' => false,
                'message' => 'FraudBD API unreachable: '.$e->getMessage(),
                'couriers' => [],
            ];
        }
    }

    /**
     * Analyze historical orders placed by this phone in the local database.
     */
    protected function analyzeLocalOrders(string $normalizedPhone): array
    {
        $variants = array_unique([
            $normalizedPhone,
            '88'.$normalizedPhone,
            '+88'.$normalizedPhone,
        ]);

        $orders = Order::where(function ($q) use ($variants, $normalizedPhone) {
            $q->whereIn('customer_phone', $variants)
                ->orWhere('customer_phone', 'like', "%{$normalizedPhone}%");
        })->orderByDesc('created_at')->get();

        $total = $orders->count();
        $delivered = 0;
        $cancelledOrReturned = 0;
        $inProgress = 0;
        $recent24h = 0;
        $cutoff = now()->subDay();

        foreach ($orders as $order) {
            $courierStatus = strtolower((string) ($order->courier_status ?? ''));
            $orderStatus = strtolower((string) $order->order_status);

            if ($order->created_at && $order->created_at->gte($cutoff)) {
                $recent24h++;
            }

            if ($orderStatus === 'cancelled' || in_array($courierStatus, ['return', 'returned', 'cancelled', 'delivery_failed'], true)) {
                $cancelledOrReturned++;
            } elseif ($orderStatus === 'delivered' || $courierStatus === 'delivered') {
                $delivered++;
            } else {
                $inProgress++;
            }
        }

        $resolved = $delivered + $cancelledOrReturned;
        $successRatio = $resolved > 0 ? round(($delivered / $resolved) * 100, 1) : null;

        return [
            'total_orders' => $total,
            'delivered' => $delivered,
            'cancelled_or_returned' => $cancelledOrReturned,
            'in_progress' => $inProgress,
            'recent_24h' => $recent24h,
            'success_ratio' => $successRatio,
            'recent_orders' => $orders->take(5)->map(fn ($o) => [
                'id' => $o->id,
                'order_number' => $o->order_number,
                'total' => (float) $o->total,
                'status' => $o->order_status,
                'courier_status' => $o->courier_status,
                'date' => $o->created_at?->format('M d, Y'),
            ])->values()->all(),
        ];
    }

    /**
     * Query BD Courier API (Pathao, Steadfast, RedX, Paperfly history).
     */
    protected function queryBdCourier(string $phone, string $apiKey, bool $fresh = false): array
    {
        $cacheKey = 'bdcourier_fraud_'.md5($phone);
        if (! $fresh && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            $response = Http::withoutVerifying()
                ->timeout(12)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->withToken($apiKey)
                ->acceptJson()
                ->asJson()
                ->post($this->bdCourierEndpoint, [
                    'phone' => $phone,
                ]);

            $json = $response->json();

            if (! $response->successful() || ! is_array($json)) {
                $msg = is_array($json) ? ($json['message'] ?? "HTTP {$response->status()}") : "HTTP {$response->status()}";
                Log::warning("BD Courier API error for {$phone}: {$msg}");

                return [
                    'configured' => true,
                    'success' => false,
                    'message' => "BD Courier API error: {$msg}",
                    'couriers' => [],
                ];
            }

            $parsed = $this->parseBdCourierPayload($json);
            Cache::put($cacheKey, $parsed, now()->addMinutes(15));

            return $parsed;
        } catch (\Throwable $e) {
            Log::error("BD Courier exception for {$phone}: ".$e->getMessage());

            return [
                'configured' => true,
                'success' => false,
                'message' => 'BD Courier API unreachable: '.$e->getMessage(),
                'couriers' => [],
            ];
        }
    }

    protected function parseBdCourierPayload(array $json): array
    {
        $rawCouriers = $json['courierData'] ?? ($json['data']['Summaries'] ?? ($json['data'] ?? []));
        $summary = is_array($rawCouriers['summary'] ?? null)
            ? $rawCouriers['summary']
            : ($json['risk_verdict'] ?? []);

        $couriers = [];
        $sumTotal = 0;
        $sumSuccess = 0;
        $sumCancel = 0;

        if (is_array($rawCouriers)) {
            foreach ($rawCouriers as $name => $stats) {
                if ($name === 'summary' || ! is_array($stats)) {
                    continue;
                }
                $total = (int) ($stats['total_parcel'] ?? $stats['total'] ?? 0);
                $success = (int) ($stats['success_parcel'] ?? $stats['delivered'] ?? 0);
                $cancel = (int) ($stats['cancelled_parcel'] ?? $stats['cancelled'] ?? $stats['returned'] ?? $stats['canceled'] ?? 0);
                $ratio = isset($stats['success_ratio'])
                    ? (float) $stats['success_ratio']
                    : ($total > 0 ? round(($success / $total) * 100, 1) : 0);

                $couriers[] = [
                    'name' => ucfirst((string) $name),
                    'total' => $total,
                    'delivered' => $success,
                    'cancelled' => $cancel,
                    'ratio' => $ratio,
                ];

                $sumTotal += $total;
                $sumSuccess += $success;
                $sumCancel += $cancel;
            }
        }

        $totalParcels = (int) ($summary['total_parcel'] ?? $summary['total_parcels'] ?? $sumTotal);
        $delivered = (int) ($summary['success_parcel'] ?? $summary['delivered'] ?? $sumSuccess);
        $cancelled = (int) ($summary['cancelled_parcel'] ?? $summary['cancelled'] ?? $sumCancel);

        $ratio = isset($json['success_ratio'])
            ? (float) $json['success_ratio']
            : (isset($summary['success_ratio'])
                ? (float) $summary['success_ratio']
                : ($totalParcels > 0 ? round(($delivered / $totalParcels) * 100, 1) : null));

        return [
            'configured' => true,
            'success' => true,
            'total_parcels' => $totalParcels,
            'delivered' => $delivered,
            'cancelled' => $cancelled,
            'success_ratio' => $ratio,
            'api_risk_level' => $json['risk_level'] ?? null,
            'couriers' => $couriers,
            'message' => 'BD Courier cross-network history retrieved.',
        ];
    }

    protected function assessOverallRisk(array $local, array $courierApi): array
    {
        $flags = [];

        if ($local['recent_24h'] >= 2) {
            $flags[] = "{$local['recent_24h']} orders placed from this number in the last 24 hours.";
        }
        if ($local['cancelled_or_returned'] > 0) {
            $flags[] = "{$local['cancelled_or_returned']} cancelled/returned order(s) in Moutoshi store history.";
        }

        $extDelivered = ($courierApi['success'] ?? false) ? (int) ($courierApi['delivered'] ?? 0) : 0;
        $extCancelled = ($courierApi['success'] ?? false) ? (int) ($courierApi['cancelled'] ?? 0) : 0;

        $combinedDelivered = $local['delivered'] + $extDelivered;
        $combinedCancelled = $local['cancelled_or_returned'] + $extCancelled;
        $combinedResolved = $combinedDelivered + $combinedCancelled;

        $ratio = $combinedResolved > 0
            ? round(($combinedDelivered / $combinedResolved) * 100, 1)
            : ($courierApi['success_ratio'] ?? null);

        if ($extCancelled > 0) {
            $flags[] = "{$extCancelled} cancelled/returned parcel(s) across Pathao/Steadfast couriers.";
        }

        if (($ratio !== null && $ratio < 60 && $combinedResolved >= 2)
            || ($combinedCancelled >= 3 && ($ratio === null || $ratio < 80))
            || (($courierApi['api_risk_level'] ?? '') === 'high' || ($courierApi['api_risk_level'] ?? '') === 'danger')) {
            return [
                'risk_level' => 'high',
                'risk_label' => 'HIGH RISK (CAUTION)',
                'risk_badge_class' => 'bg-red-100 text-red-800 border-red-300',
                'summary_ratio' => $ratio,
                'message' => 'High return/cancellation risk detected. Confirm via phone call or request advance delivery charge.',
                'flags' => $flags,
            ];
        }

        if (($ratio !== null && $ratio < 85 && $combinedResolved >= 1)
            || ($combinedCancelled >= 1 && $combinedResolved <= 3)
            || $local['recent_24h'] >= 3
            || (($courierApi['api_risk_level'] ?? '') === 'medium')) {
            return [
                'risk_level' => 'moderate',
                'risk_label' => 'MODERATE RISK',
                'risk_badge_class' => 'bg-amber-100 text-amber-800 border-amber-300',
                'summary_ratio' => $ratio,
                'message' => 'Mixed history or repeated recent orders. Verify order by phone before dispatching.',
                'flags' => $flags,
            ];
        }

        if ($combinedDelivered >= 1) {
            return [
                'risk_level' => 'safe',
                'risk_label' => 'LOW RISK (TRUSTED)',
                'risk_badge_class' => 'bg-green-100 text-green-800 border-green-300',
                'summary_ratio' => $ratio,
                'message' => 'Clean delivery track record with high completion ratio.',
                'flags' => $flags,
            ];
        }

        return [
            'risk_level' => 'new',
            'risk_label' => 'NEW CUSTOMER',
            'risk_badge_class' => 'bg-blue-100 text-blue-800 border-blue-300',
            'summary_ratio' => null,
            'message' => 'No prior cancellations or deliveries found for this phone number.',
            'flags' => $flags,
        ];
    }
}
