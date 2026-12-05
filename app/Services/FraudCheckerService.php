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
            $digits = '0' . $digits;
        }

        return $digits;
    }

    public function isValidBdPhone(string $normalizedPhone): bool
    {
        return (bool) preg_match('/^01[3-9]\d{8}$/', $normalizedPhone);
    }

    /**
     * Run local store history + optional BD Courier API fraud check.
     */
    public function check(string $rawPhone, bool $fresh = false, ?string $overrideApiKey = null): array
    {
        $phone = $this->normalizePhone($rawPhone);
        $validFormat = $this->isValidBdPhone($phone);

        if (!$validFormat) {
            return [
                'success' => false,
                'phone' => $phone ?: $rawPhone,
                'valid_format' => false,
                'risk_level' => 'invalid',
                'risk_label' => 'INVALID PHONE NUMBER',
                'risk_badge_class' => 'bg-red-100 text-red-800 border-red-300',
                'message' => 'Invalid Bangladeshi phone format (expected 11 digits starting with 013-019).',
                'local' => null,
                'courier_api' => ['configured' => false, 'success' => false],
                'flags' => ['Phone number format is invalid for BD couriers.'],
            ];
        }

        $localStats = $this->analyzeLocalOrders($phone);

        $apiKey = trim((string) ($overrideApiKey ?? Setting::get('bdcourier_api_key', '')));
        $courierApi = $apiKey !== ''
            ? $this->queryBdCourier($phone, $apiKey, $fresh)
            : [
                'configured' => false,
                'success' => false,
                'message' => 'BD Courier API key not configured (using Moutoshi store history only).',
                'couriers' => [],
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
     * Analyze historical orders placed by this phone in the local database.
     */
    protected function analyzeLocalOrders(string $normalizedPhone): array
    {
        $variants = array_unique([
            $normalizedPhone,
            '88' . $normalizedPhone,
            '+88' . $normalizedPhone,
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
        $cacheKey = 'bdcourier_fraud_' . md5($phone);
        if (!$fresh && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            $response = Http::withoutVerifying()
                ->timeout(12)
                ->withToken($apiKey)
                ->acceptJson()
                ->asJson()
                ->post($this->bdCourierEndpoint, [
                    'phone' => $phone,
                ]);

            $json = $response->json();

            if (!$response->successful() || !is_array($json)) {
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
            Log::error("BD Courier exception for {$phone}: " . $e->getMessage());
            return [
                'configured' => true,
                'success' => false,
                'message' => 'BD Courier API unreachable: ' . $e->getMessage(),
                'couriers' => [],
            ];
        }
    }

    protected function parseBdCourierPayload(array $json): array
    {
        $rawCouriers = $json['courierData'] ?? ($json['data'] ?? []);
        $summary = is_array($rawCouriers['summary'] ?? null)
            ? $rawCouriers['summary']
            : ($json['risk_verdict'] ?? []);

        $couriers = [];
        $sumTotal = 0;
        $sumSuccess = 0;
        $sumCancel = 0;

        if (is_array($rawCouriers)) {
            foreach ($rawCouriers as $name => $stats) {
                if ($name === 'summary' || !is_array($stats)) {
                    continue;
                }
                $total = (int) ($stats['total_parcel'] ?? $stats['total'] ?? 0);
                $success = (int) ($stats['success_parcel'] ?? $stats['delivered'] ?? 0);
                $cancel = (int) ($stats['cancelled_parcel'] ?? $stats['cancelled'] ?? $stats['returned'] ?? 0);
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

        $extTotal = ($courierApi['success'] ?? false) ? (int) ($courierApi['total_parcels'] ?? 0) : 0;
        $extDelivered = ($courierApi['success'] ?? false) ? (int) ($courierApi['delivered'] ?? 0) : 0;
        $extCancelled = ($courierApi['success'] ?? false) ? (int) ($courierApi['cancelled'] ?? 0) : 0;

        $combinedDelivered = $local['delivered'] + $extDelivered;
        $combinedCancelled = $local['cancelled_or_returned'] + $extCancelled;
        $combinedResolved = $combinedDelivered + $combinedCancelled;

        $ratio = $combinedResolved > 0
            ? round(($combinedDelivered / $combinedResolved) * 100, 1)
            : ($courierApi['success_ratio'] ?? null);

        if ($extCancelled > 0) {
            $flags[] = "{$extCancelled} cancelled/returned parcel(s) across BD couriers.";
        }

        // High Risk: low completion ratio (<60%), repeated cancellations (>=3 with <80% rate), or API flagged high/danger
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

        // Moderate Risk: completion below 85%, early cancellation on small history, or 3+ orders within 24h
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

        // Safe / Trusted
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

        // New Customer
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
