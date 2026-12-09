<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;

class SmsNotificationService
{
    /**
     * Normalize Bangladeshi mobile numbers into 8801XXXXXXXXX (13 digits).
     */
    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', trim($phone)) ?? '';

        if (str_starts_with($digits, '01') && strlen($digits) === 11) {
            return '88'.$digits;
        }
        if (str_starts_with($digits, '1') && strlen($digits) === 10) {
            return '880'.$digits;
        }
        if (str_starts_with($digits, '8801') && strlen($digits) === 13) {
            return $digits;
        }

        return $digits;
    }

    /**
     * Format local 11-digit Bangladeshi mobile number (01XXXXXXXXX) for gateways that prefer local format.
     */
    public function localBdPhone(string $phone): string
    {
        $normalized = $this->normalizePhone($phone);
        if (str_starts_with($normalized, '8801') && strlen($normalized) === 13) {
            return substr($normalized, 2);
        }

        return $normalized;
    }

    /**
     * Check whether automatic SMS delivery is enabled and configured.
     *
     * @param  array<string, mixed>  $overrides
     */
    public function isConfigured(array $overrides = []): bool
    {
        $enabled = (string) ($overrides['sms_enabled'] ?? Setting::get('sms_enabled', '0'));
        if ($enabled !== '1') {
            return false;
        }

        $provider = (string) ($overrides['sms_provider'] ?? Setting::get('sms_provider', 'textbee'));

        return match ($provider) {
            'textbee' => trim((string) ($overrides['sms_api_key'] ?? Setting::get('sms_api_key', ''))) !== '',
            'bulksmsbd' => trim((string) ($overrides['sms_api_key'] ?? Setting::get('sms_api_key', ''))) !== ''
                && trim((string) ($overrides['sms_sender_id'] ?? Setting::get('sms_sender_id', ''))) !== '',
            'alpha_sms', 'greenweb' => trim((string) ($overrides['sms_api_key'] ?? Setting::get('sms_api_key', ''))) !== '',
            'webhook' => trim((string) ($overrides['sms_webhook_url'] ?? Setting::get('sms_webhook_url', ''))) !== '',
            default => false,
        };
    }

    /**
     * Build a crisp customer order confirmation SMS (fits cleanly in 1-2 GSM segments).
     */
    public function buildCustomerOrderSms(Order $order): string
    {
        $storeName = trim((string) Setting::get('site_name', 'Moutoshi Handbag')) ?: 'Moutoshi Handbag';
        $helpline = trim((string) Setting::get('phone', '01721551970')) ?: '01721551970';
        $total = number_format((float) $order->total, 0);
        $trackUrl = route('order.track', [
            'order_number' => $order->order_number,
            'phone' => $order->customer_phone,
        ]);

        return "Assalamu Alaikum {$order->customer_name}! Your {$storeName} order #{$order->order_number} is confirmed. Total: Tk {$total} (COD). Track: {$trackUrl} Helpline: {$helpline}";
    }

    /**
     * Build a concise admin new-order alert SMS.
     */
    public function buildAdminOrderSms(Order $order): string
    {
        $order->loadMissing('items');
        $qty = (int) $order->items->sum('quantity');
        $total = number_format((float) $order->total, 0);
        $zone = $order->city_zone === 'inside_dhaka' ? 'Inside Dhaka' : 'Outside Dhaka';

        return "New Order #{$order->order_number}! {$order->customer_name} ({$order->customer_phone}), Tk {$total}, {$qty} bag(s), {$zone}.";
    }

    /**
     * Send automatic order confirmation SMS to the customer's phone number.
     *
     * @param  array<string, mixed>  $overrides
     * @return array{sent: bool, message: string}
     */
    public function sendOrderConfirmation(Order $order, array $overrides = []): array
    {
        if (! $this->isConfigured($overrides)) {
            return [
                'sent' => false,
                'message' => 'Automatic SMS gateway is not enabled/configured in Admin → Settings.',
            ];
        }

        $phone = $this->normalizePhone((string) $order->customer_phone);
        if (strlen($phone) < 10) {
            return ['sent' => false, 'message' => 'Invalid customer phone number for SMS.'];
        }

        return $this->dispatch($phone, $this->buildCustomerOrderSms($order), [
            'event' => 'customer_order_confirmation',
            'order_number' => $order->order_number,
            'customer_name' => $order->customer_name,
            'total' => (float) $order->total,
        ], $overrides);
    }

    /**
     * Send an automatic new-order alert SMS to the store owner's phone number (if configured).
     *
     * @param  array<string, mixed>  $overrides
     * @return array{sent: bool, message: string}
     */
    public function sendAdminOrderAlert(Order $order, array $overrides = []): array
    {
        if (! $this->isConfigured($overrides)) {
            return ['sent' => false, 'message' => 'SMS gateway not enabled.'];
        }

        $adminPhone = trim((string) ($overrides['admin_order_phone'] ?? Setting::get('admin_order_phone', '')));
        if ($adminPhone === '') {
            return ['sent' => false, 'message' => 'No admin alert phone configured.'];
        }

        $phone = $this->normalizePhone($adminPhone);
        if (strlen($phone) < 10) {
            return ['sent' => false, 'message' => 'Invalid admin alert phone number.'];
        }

        return $this->dispatch($phone, $this->buildAdminOrderSms($order), [
            'event' => 'admin_new_order_alert',
            'order_number' => $order->order_number,
            'customer_name' => $order->customer_name,
            'total' => (float) $order->total,
        ], $overrides);
    }

    /**
     * Send a test SMS from Admin Settings.
     *
     * @param  array<string, mixed>  $overrides
     * @return array{success: bool, message: string}
     */
    public function testConnection(string $toPhone, array $overrides = []): array
    {
        $overrides['sms_enabled'] = '1';
        if (! $this->isConfigured($overrides)) {
            return [
                'success' => false,
                'message' => 'Please enter the required API Key / Sender ID or Webhook URL for your selected SMS provider.',
            ];
        }

        $phone = $this->normalizePhone($toPhone);
        if (strlen($phone) < 10) {
            return [
                'success' => false,
                'message' => 'Please enter a valid Bangladeshi mobile number (e.g. 017XXXXXXXX).',
            ];
        }

        $storeName = trim((string) Setting::get('site_name', 'Moutoshi Handbag')) ?: 'Moutoshi Handbag';
        $result = $this->dispatch(
            $phone,
            "Test SMS from {$storeName}: Your automatic order SMS notification is working!",
            ['event' => 'test_sms', 'order_number' => 'MH-TEST01'],
            $overrides
        );

        return [
            'success' => $result['sent'],
            'message' => $result['message'],
        ];
    }

    /**
     * Dispatch an SMS message via the selected Bangladeshi or custom HTTP gateway over IPv4 HTTPS.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $overrides
     * @return array{sent: bool, message: string}
     */
    protected function dispatch(string $phoneBd, string $message, array $meta = [], array $overrides = []): array
    {
        $provider = (string) ($overrides['sms_provider'] ?? Setting::get('sms_provider', 'textbee'));
        $apiKey = trim((string) ($overrides['sms_api_key'] ?? Setting::get('sms_api_key', '')));
        $senderId = trim((string) ($overrides['sms_sender_id'] ?? Setting::get('sms_sender_id', '')));
        $deviceId = trim((string) ($overrides['sms_device_id'] ?? Setting::get('sms_device_id', '')));

        try {
            $http = Http::timeout(12)->withOptions([
                'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
            ]);

            if ($provider === 'textbee') {
                $payload = [
                    'recipients' => ['+'.$phoneBd],
                    'message' => $message,
                ];
                if ($deviceId !== '') {
                    $payload['deviceId'] = $deviceId;
                }

                $response = $http->withHeaders([
                    'x-api-key' => $apiKey,
                ])->post('https://api.textbee.dev/api/v1/gateway/send-sms', $payload);

                if ($response->status() === 404 && $deviceId !== '') {
                    $response = $http->withHeaders([
                        'x-api-key' => $apiKey,
                    ])->post("https://api.textbee.dev/api/v1/gateway/devices/{$deviceId}/send-sms", [
                        'recipients' => ['+'.$phoneBd],
                        'message' => $message,
                    ]);
                }

                if ($response->successful()) {
                    return ['sent' => true, 'message' => "SMS queued via TextBee Android SIM to +{$phoneBd}."];
                }

                $errMsg = $response->json('message') ?? $response->json('error') ?? substr($response->body(), 0, 200);
                if (is_array($errMsg)) {
                    $errMsg = implode(', ', $errMsg);
                }

                return ['sent' => false, 'message' => "TextBee HTTP {$response->status()}: {$errMsg}"];
            }

            if ($provider === 'bulksmsbd') {
                $response = $http->asForm()->post('https://bulksmsbd.net/api/smsapi', [
                    'api_key' => $apiKey,
                    'type' => 'text',
                    'number' => $phoneBd,
                    'senderid' => $senderId,
                    'message' => $message,
                ]);

                $code = (int) ($response->json('response_code') ?? 0);
                if ($response->successful() && ($code === 202 || $code === 200 || str_contains(strtolower($response->body()), 'success'))) {
                    return ['sent' => true, 'message' => "SMS sent via BulkSMSBD to +{$phoneBd}."];
                }

                $errMsg = $response->json('error_message') ?: substr($response->body(), 0, 200);

                return ['sent' => false, 'message' => "BulkSMSBD error ({$code}): {$errMsg}"];
            }

            if ($provider === 'alpha_sms') {
                $payload = [
                    'api_key' => $apiKey,
                    'msg' => $message,
                    'to' => $phoneBd,
                ];
                if ($senderId !== '') {
                    $payload['sender_id'] = $senderId;
                }

                $response = $http->asForm()->post('https://api.sms.net.bd/sendsms', $payload);
                $errCode = $response->json('error');

                if ($response->successful() && ($errCode === 0 || $errCode === '0')) {
                    return ['sent' => true, 'message' => "SMS sent via Alpha SMS to +{$phoneBd}."];
                }

                $errMsg = $response->json('msg') ?: substr($response->body(), 0, 200);

                return ['sent' => false, 'message' => "Alpha SMS error: {$errMsg}"];
            }

            if ($provider === 'greenweb') {
                $response = $http->asForm()->post('https://api.greenweb.com.bd/api.php', [
                    'token' => $apiKey,
                    'to' => $this->localBdPhone($phoneBd),
                    'message' => $message,
                ]);

                $body = trim($response->body());
                if ($response->successful() && str_contains(strtolower($body), 'ok:')) {
                    return ['sent' => true, 'message' => "SMS sent via GreenWeb to +{$phoneBd}."];
                }

                return ['sent' => false, 'message' => 'GreenWeb SMS error: '.substr($body, 0, 200)];
            }

            if ($provider === 'webhook') {
                $webhookUrl = trim((string) ($overrides['sms_webhook_url'] ?? Setting::get('sms_webhook_url', '')));
                $req = $apiKey !== '' ? $http->withToken($apiKey) : $http;

                $response = $req->post($webhookUrl, [
                    'phone' => $phoneBd,
                    'phone_local' => $this->localBdPhone($phoneBd),
                    'sender_id' => $senderId !== '' ? $senderId : null,
                    'message' => $message,
                    'meta' => $meta,
                ]);

                if ($response->successful()) {
                    return ['sent' => true, 'message' => "SMS sent via Custom SMS Gateway to +{$phoneBd}."];
                }

                return ['sent' => false, 'message' => "Custom SMS Webhook HTTP {$response->status()}: ".substr($response->body(), 0, 200)];
            }

            return ['sent' => false, 'message' => 'Unknown SMS provider selected.'];
        } catch (\Throwable $e) {
            return ['sent' => false, 'message' => 'SMS request error: '.$e->getMessage()];
        }
    }
}
