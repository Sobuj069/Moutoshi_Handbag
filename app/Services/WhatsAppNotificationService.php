<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;

class WhatsAppNotificationService
{
    /**
     * Normalize Bangladeshi mobile numbers into international WhatsApp digits (8801XXXXXXXXX).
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
     * Format a clean, friendly order confirmation message for WhatsApp.
     */
    public function buildOrderMessage(Order $order): string
    {
        $order->loadMissing('items');

        $itemsText = $order->items->map(function ($item): string {
            $variant = $item->variant_name ? " ({$item->variant_name})" : '';

            return "• {$item->product_name}{$variant} × {$item->quantity} — ৳".number_format((float) $item->total, 0);
        })->implode("\n");

        $trackUrl = route('order.track', [
            'order_number' => $order->order_number,
            'phone' => $order->customer_phone,
        ]);

        return "Assalamu Alaikum {$order->customer_name}!\n"
            ."আপনার *Moutoshi Handbag* অর্ডারটি সফলভাবে কনফার্ম হয়েছে।\n\n"
            ."*Order ID:* #{$order->order_number}\n"
            ."*Items:*\n{$itemsText}\n\n"
            .'*Subtotal:* ৳'.number_format((float) $order->subtotal, 0)."\n"
            .'*Delivery:* ৳'.number_format((float) $order->delivery_charge, 0)."\n"
            .'*Total Payable:* ৳'.number_format((float) $order->total, 0)."\n"
            ."*Address:* {$order->delivery_address}\n\n"
            ."Track Order: {$trackUrl}\n"
            .'ধন্যবাদ Moutoshi Handbag থেকে শপিং করার জন্য!';
    }

    /**
     * Build a 1-click wa.me fallback link for manual WhatsApp confirmation.
     */
    public function buildWaMeLink(Order $order): ?string
    {
        $phone = $this->normalizePhone((string) $order->customer_phone);
        if ($phone === '') {
            return null;
        }

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($this->buildOrderMessage($order));
    }

    /**
     * Check whether automatic WhatsApp API messaging is configured in Admin Settings.
     *
     * @param  array<string, mixed>  $overrides
     */
    public function isConfigured(array $overrides = []): bool
    {
        $enabled = (string) ($overrides['whatsapp_enabled'] ?? Setting::get('whatsapp_enabled', '0'));
        if ($enabled !== '1') {
            return false;
        }

        $provider = (string) ($overrides['whatsapp_provider'] ?? Setting::get('whatsapp_provider', 'meta_cloud'));

        return match ($provider) {
            'meta_cloud' => trim((string) ($overrides['whatsapp_phone_number_id'] ?? Setting::get('whatsapp_phone_number_id', ''))) !== ''
                && trim((string) ($overrides['whatsapp_access_token'] ?? Setting::get('whatsapp_access_token', ''))) !== '',
            'ultramsg' => trim((string) ($overrides['whatsapp_instance_id'] ?? Setting::get('whatsapp_instance_id', ''))) !== ''
                && trim((string) ($overrides['whatsapp_token'] ?? Setting::get('whatsapp_token', ''))) !== '',
            'webhook' => trim((string) ($overrides['whatsapp_webhook_url'] ?? Setting::get('whatsapp_webhook_url', ''))) !== '',
            default => false,
        };
    }

    /**
     * Automatically send a WhatsApp order confirmation to the customer's phone number.
     *
     * @return array{sent: bool, message: string}
     */
    public function sendOrderConfirmation(Order $order, array $overrides = []): array
    {
        if (! $this->isConfigured($overrides)) {
            return [
                'sent' => false,
                'message' => 'Automatic WhatsApp API is not enabled/configured in Admin → Settings.',
            ];
        }

        $phone = $this->normalizePhone((string) $order->customer_phone);
        if (strlen($phone) < 10) {
            return ['sent' => false, 'message' => 'Invalid customer phone number for WhatsApp.'];
        }

        $message = $this->buildOrderMessage($order);

        return $this->dispatch($phone, $message, [
            'order_number' => $order->order_number,
            'customer_name' => $order->customer_name,
            'total' => (float) $order->total,
        ], $overrides);
    }

    /**
     * Send a test WhatsApp message from Admin Settings.
     *
     * @param  array<string, mixed>  $overrides
     * @return array{success: bool, message: string}
     */
    public function testConnection(string $toPhone, array $overrides = []): array
    {
        $overrides['whatsapp_enabled'] = '1';
        if (! $this->isConfigured($overrides)) {
            return [
                'success' => false,
                'message' => 'Please fill in the required credentials for your selected WhatsApp provider before testing.',
            ];
        }

        $phone = $this->normalizePhone($toPhone);
        if (strlen($phone) < 10) {
            return [
                'success' => false,
                'message' => 'Please enter a valid Bangladeshi WhatsApp number (e.g. 017XXXXXXXX).',
            ];
        }

        $testMessage = 'Assalamu Alaikum! This is a test WhatsApp order notification from *Moutoshi Handbag* (moutoshihandbag.shop). Your automatic WhatsApp alerts are working!';

        $result = $this->dispatch($phone, $testMessage, [
            'order_number' => 'MH-TEST01',
            'customer_name' => 'Test Customer',
            'total' => 850,
        ], $overrides);

        return [
            'success' => $result['sent'],
            'message' => $result['message'],
        ];
    }

    /**
     * Dispatch a WhatsApp message via the configured provider over IPv4 HTTPS.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $overrides
     * @return array{sent: bool, message: string}
     */
    protected function dispatch(string $phoneBd, string $message, array $meta = [], array $overrides = []): array
    {
        $provider = (string) ($overrides['whatsapp_provider'] ?? Setting::get('whatsapp_provider', 'meta_cloud'));

        try {
            $http = Http::timeout(12)->withOptions([
                'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
            ]);

            if ($provider === 'meta_cloud') {
                $phoneNumberId = trim((string) ($overrides['whatsapp_phone_number_id'] ?? Setting::get('whatsapp_phone_number_id', '')));
                $accessToken = trim((string) ($overrides['whatsapp_access_token'] ?? Setting::get('whatsapp_access_token', '')));
                $templateName = trim((string) ($overrides['whatsapp_template_name'] ?? Setting::get('whatsapp_template_name', '')));
                $templateLang = trim((string) ($overrides['whatsapp_template_lang'] ?? Setting::get('whatsapp_template_lang', 'en_US'))) ?: 'en_US';

                $payload = [
                    'messaging_product' => 'whatsapp',
                    'to' => $phoneBd,
                ];

                if ($templateName !== '') {
                    $payload['type'] = 'template';
                    $payload['template'] = [
                        'name' => $templateName,
                        'language' => ['code' => $templateLang],
                    ];
                    if ($templateName !== 'hello_world') {
                        $payload['template']['components'] = [[
                            'type' => 'body',
                            'parameters' => [
                                ['type' => 'text', 'text' => (string) ($meta['customer_name'] ?? 'Customer')],
                                ['type' => 'text', 'text' => (string) ($meta['order_number'] ?? 'MH-ORDER')],
                                ['type' => 'text', 'text' => '৳'.number_format((float) ($meta['total'] ?? 0), 0)],
                            ],
                        ]];
                    }
                } else {
                    $payload['type'] = 'text';
                    $payload['text'] = [
                        'preview_url' => false,
                        'body' => $message,
                    ];
                }

                $response = $http->withToken($accessToken)
                    ->post("https://graph.facebook.com/v21.0/{$phoneNumberId}/messages", $payload);

                if ($response->successful()) {
                    return ['sent' => true, 'message' => "WhatsApp message sent via Meta Cloud API to +{$phoneBd}."];
                }

                $errMsg = $response->json('error.message') ?? $response->body();

                return ['sent' => false, 'message' => "Meta WhatsApp API HTTP {$response->status()}: {$errMsg}"];
            }

            if ($provider === 'ultramsg') {
                $instanceId = trim((string) ($overrides['whatsapp_instance_id'] ?? Setting::get('whatsapp_instance_id', '')));
                $token = trim((string) ($overrides['whatsapp_token'] ?? Setting::get('whatsapp_token', '')));

                $response = $http->asForm()->post("https://api.ultramsg.com/{$instanceId}/messages/chat", [
                    'token' => $token,
                    'to' => $phoneBd,
                    'body' => $message,
                ]);

                if ($response->successful() && ! $response->json('error')) {
                    return ['sent' => true, 'message' => "WhatsApp message sent via UltraMsg to +{$phoneBd}."];
                }

                $errMsg = is_string($response->json('error')) ? $response->json('error') : $response->body();

                return ['sent' => false, 'message' => "UltraMsg HTTP {$response->status()}: {$errMsg}"];
            }

            if ($provider === 'webhook') {
                $webhookUrl = trim((string) ($overrides['whatsapp_webhook_url'] ?? Setting::get('whatsapp_webhook_url', '')));
                $webhookToken = trim((string) ($overrides['whatsapp_webhook_token'] ?? Setting::get('whatsapp_webhook_token', '')));

                $req = $webhookToken !== '' ? $http->withToken($webhookToken) : $http;
                $response = $req->post($webhookUrl, [
                    'phone' => $phoneBd,
                    'phone_bd' => '+'.$phoneBd,
                    'message' => $message,
                    'order_number' => $meta['order_number'] ?? null,
                    'customer_name' => $meta['customer_name'] ?? null,
                    'total' => $meta['total'] ?? null,
                ]);

                if ($response->successful()) {
                    return ['sent' => true, 'message' => "WhatsApp message sent via Custom Gateway to +{$phoneBd}."];
                }

                return ['sent' => false, 'message' => "WhatsApp Webhook HTTP {$response->status()}: ".substr($response->body(), 0, 200)];
            }

            return ['sent' => false, 'message' => 'Unknown WhatsApp provider selected.'];
        } catch (\Throwable $e) {
            return ['sent' => false, 'message' => 'WhatsApp request error: '.$e->getMessage()];
        }
    }
}
