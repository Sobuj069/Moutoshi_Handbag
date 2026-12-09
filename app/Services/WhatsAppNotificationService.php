<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;

class WhatsAppNotificationService
{
    public function __construct(
        protected ?InvoiceImageService $invoiceImageService = null
    ) {
        $this->invoiceImageService ??= app(InvoiceImageService::class);
    }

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
     * Format a crisp, structured official Invoice message for WhatsApp.
     */
    public function buildOrderMessage(Order $order): string
    {
        $order->loadMissing('items');

        $itemsText = $order->items->values()->map(function ($item, int $index): string {
            $num = $index + 1;
            $variant = $item->variant_name ? " ({$item->variant_name})" : '';
            $unitPrice = number_format((float) $item->price, 0);
            $lineTotal = number_format((float) $item->total, 0);

            return "{$num}. *{$item->product_name}*{$variant}\n"
                ."   {$item->quantity} × ৳{$unitPrice} = *৳{$lineTotal}*";
        })->implode("\n");

        $zoneLabel = $order->city_zone === 'inside_dhaka' ? 'Inside Dhaka' : 'Outside Dhaka';
        $paymentLabel = match ($order->payment_method) {
            'cash_on_delivery', 'cod' => 'Cash on Delivery',
            default => ucwords(str_replace('_', ' ', (string) ($order->payment_method ?: 'Cash on Delivery'))),
        };
        $statusLabel = ucfirst((string) ($order->order_status ?: 'pending'));
        $orderDate = $order->created_at ? $order->created_at->format('d M Y, h:i A') : now()->format('d M Y, h:i A');
        $helpline = trim((string) Setting::get('phone', '+880 1721-551970')) ?: '+880 1721-551970';

        $trackUrl = route('order.track', [
            'order_number' => $order->order_number,
            'phone' => $order->customer_phone,
        ]);

        $discountLine = (float) $order->discount > 0
            ? 'Discount: -৳'.number_format((float) $order->discount, 0)."\n"
            : '';

        return "━━━━━━━━━━━━━━━━━━━━\n"
            ."👜 *MOUTOSHI HANDBAG*\n"
            ."_Official Order Invoice_\n"
            ."━━━━━━━━━━━━━━━━━━━━\n\n"
            ."🧾 *Invoice No:* #{$order->order_number}\n"
            ."📅 *Date:* {$orderDate}\n"
            ."📌 *Status:* {$statusLabel}\n\n"
            ."👤 *BILL TO*\n"
            ."Name: {$order->customer_name}\n"
            ."Phone: {$order->customer_phone}\n"
            ."Address: {$order->delivery_address}\n"
            ."Zone: {$zoneLabel}\n\n"
            ."📦 *ORDER ITEMS*\n"
            ."────────────────────\n"
            ."{$itemsText}\n"
            ."────────────────────\n\n"
            ."💰 *PAYMENT SUMMARY*\n"
            .'Subtotal: ৳'.number_format((float) $order->subtotal, 0)."\n"
            ."Delivery ({$zoneLabel}): ৳".number_format((float) $order->delivery_charge, 0)."\n"
            .$discountLine
            ."━━━━━━━━━━━━━━━━━━━━\n"
            .'*TOTAL PAYABLE: ৳'.number_format((float) $order->total, 0)."*\n"
            ."Payment: {$paymentLabel}\n"
            ."━━━━━━━━━━━━━━━━━━━━\n\n"
            ."🔎 *Track Order:*\n{$trackUrl}\n\n"
            ."📞 Helpline: {$helpline}\n"
            .'_ধন্যবাদ Moutoshi Handbag থেকে শপিং করার জন্য! 💛_';
    }

    /**
     * Build a clean direct WhatsApp chat URL (no prefilled text wall — ready to paste/send the Invoice image).
     */
    public function buildDirectChatUrl(Order $order): ?string
    {
        $phone = $this->normalizePhone((string) $order->customer_phone);
        if ($phone === '') {
            return null;
        }

        return 'https://wa.me/'.$phone;
    }

    /**
     * Build a signed public PNG invoice URL for this order.
     */
    public function invoiceImageUrl(Order $order): string
    {
        return $this->invoiceImageService->publicImageUrl($order);
    }

    /**
     * Build a 1-click wa.me link (defaults to clean chat URL with no text wall).
     */
    public function buildWaMeLink(Order $order, ?string $customMessage = null): ?string
    {
        $phone = $this->normalizePhone((string) $order->customer_phone);
        if ($phone === '') {
            return null;
        }

        if ($customMessage !== null && trim($customMessage) !== '') {
            return 'https://wa.me/'.$phone.'?text='.rawurlencode($customMessage);
        }

        return 'https://wa.me/'.$phone;
    }

    /**
     * Build a normalized payload for bulk visual Invoice PNG WhatsApp sending in Admin Orders.
     *
     * @return array<string, mixed>
     */
    public function buildBulkOrderPayload(Order $order, ?string $customMessage = null): array
    {
        $order->loadMissing('items');

        $waPhone = $this->normalizePhone((string) $order->customer_phone);
        $invoiceImageUrl = $this->invoiceImageUrl($order);

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'customer_name' => $order->customer_name,
            'customer_phone' => $order->customer_phone,
            'wa_phone' => $waPhone,
            'total_formatted' => '৳'.number_format((float) $order->total, 0),
            'order_status' => ucfirst((string) $order->order_status),
            'items_count' => $order->items->sum('quantity'),
            'invoice_image_url' => $invoiceImageUrl,
            'invoice_download_url' => $invoiceImageUrl.'?download=1',
            'invoice_html_url' => route('admin.orders.invoice', $order->id),
            'wa_chat_url' => $waPhone !== '' ? 'https://wa.me/'.$waPhone : null,
            'wa_url' => $waPhone !== '' ? 'https://wa.me/'.$waPhone : null,
        ];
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
     * Automatically send the visual Invoice PNG directly to the customer's WhatsApp (no text wall).
     *
     * @param  array<string, mixed>  $overrides
     * @return array{sent: bool, message: string}
     */
    public function sendOrderConfirmation(Order $order, array $overrides = [], ?string $customMessage = null): array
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

        $invoiceImageUrl = $this->invoiceImageUrl($order);

        return $this->dispatch($phone, $customMessage ?? '', [
            'order_number' => $order->order_number,
            'customer_name' => $order->customer_name,
            'total' => (float) $order->total,
            'invoice_image_url' => $invoiceImageUrl,
            'filename' => "Invoice-{$order->order_number}.png",
        ], $overrides);
    }

    /**
     * Send an instant New Order alert to the store owner's WhatsApp number (when configured).
     *
     * @param  array<string, mixed>  $overrides
     * @return array{sent: bool, message: string}
     */
    public function sendAdminOrderAlert(Order $order, array $overrides = []): array
    {
        if (! $this->isConfigured($overrides)) {
            return ['sent' => false, 'message' => 'WhatsApp API not configured.'];
        }

        $adminPhone = trim((string) ($overrides['admin_order_phone'] ?? Setting::get('admin_order_phone', '')));
        if ($adminPhone === '') {
            return ['sent' => false, 'message' => 'No admin alert phone configured.'];
        }

        $phone = $this->normalizePhone($adminPhone);
        if (strlen($phone) < 10) {
            return ['sent' => false, 'message' => 'Invalid admin alert phone number.'];
        }

        $order->loadMissing('items');
        $qty = (int) $order->items->sum('quantity');
        $total = number_format((float) $order->total, 0);
        $zone = $order->city_zone === 'inside_dhaka' ? 'Inside Dhaka' : 'Outside Dhaka';

        $alertText = "🛍️ *NEW ORDER #{$order->order_number}*\n"
            ."Customer: {$order->customer_name}\n"
            ."Phone: {$order->customer_phone}\n"
            ."Items: {$qty} bag(s) | Total: *৳{$total}*\n"
            ."Zone: {$zone}\n"
            ."Address: {$order->delivery_address}";

        return $this->dispatch($phone, $alertText, [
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
                $invoiceImageUrl = trim((string) ($meta['invoice_image_url'] ?? ''));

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
                        $components = [];
                        if ($invoiceImageUrl !== '') {
                            $components[] = [
                                'type' => 'header',
                                'parameters' => [[
                                    'type' => 'image',
                                    'image' => ['link' => $invoiceImageUrl],
                                ]],
                            ];
                        }
                        $components[] = [
                            'type' => 'body',
                            'parameters' => [
                                ['type' => 'text', 'text' => (string) ($meta['customer_name'] ?? 'Customer')],
                                ['type' => 'text', 'text' => (string) ($meta['order_number'] ?? 'MH-ORDER')],
                                ['type' => 'text', 'text' => '৳'.number_format((float) ($meta['total'] ?? 0), 0)],
                            ],
                        ];
                        $payload['template']['components'] = $components;
                    }
                } elseif ($invoiceImageUrl !== '') {
                    $payload['type'] = 'image';
                    $payload['image'] = [
                        'link' => $invoiceImageUrl,
                    ];
                    if (trim($message) !== '') {
                        $payload['image']['caption'] = trim($message);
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
                    return ['sent' => true, 'message' => "WhatsApp Invoice image sent via Meta Cloud API to +{$phoneBd}."];
                }

                $errMsg = $response->json('error.message') ?? $response->body();

                return ['sent' => false, 'message' => "Meta WhatsApp API HTTP {$response->status()}: {$errMsg}"];
            }

            if ($provider === 'ultramsg') {
                $instanceId = trim((string) ($overrides['whatsapp_instance_id'] ?? Setting::get('whatsapp_instance_id', '')));
                $token = trim((string) ($overrides['whatsapp_token'] ?? Setting::get('whatsapp_token', '')));
                $invoiceImageUrl = trim((string) ($meta['invoice_image_url'] ?? ''));

                if ($invoiceImageUrl !== '') {
                    $response = $http->asForm()->post("https://api.ultramsg.com/{$instanceId}/messages/image", [
                        'token' => $token,
                        'to' => $phoneBd,
                        'image' => $invoiceImageUrl,
                        'caption' => trim($message),
                    ]);
                } else {
                    $response = $http->asForm()->post("https://api.ultramsg.com/{$instanceId}/messages/chat", [
                        'token' => $token,
                        'to' => $phoneBd,
                        'body' => $message,
                    ]);
                }

                if ($response->successful() && ! $response->json('error')) {
                    return ['sent' => true, 'message' => "WhatsApp Invoice image sent via UltraMsg to +{$phoneBd}."];
                }

                $errMsg = is_string($response->json('error')) ? $response->json('error') : $response->body();

                return ['sent' => false, 'message' => "UltraMsg HTTP {$response->status()}: {$errMsg}"];
            }

            if ($provider === 'webhook') {
                $webhookUrl = trim((string) ($overrides['whatsapp_webhook_url'] ?? Setting::get('whatsapp_webhook_url', '')));
                $webhookToken = trim((string) ($overrides['whatsapp_webhook_token'] ?? Setting::get('whatsapp_webhook_token', '')));
                $invoiceImageUrl = trim((string) ($meta['invoice_image_url'] ?? ''));

                $req = $webhookToken !== '' ? $http->withToken($webhookToken) : $http;
                $response = $req->post($webhookUrl, [
                    'type' => $invoiceImageUrl !== '' ? 'image' : 'text',
                    'phone' => $phoneBd,
                    'phone_bd' => '+'.$phoneBd,
                    'invoice_image_url' => $invoiceImageUrl !== '' ? $invoiceImageUrl : null,
                    'filename' => $meta['filename'] ?? null,
                    'message' => $message,
                    'order_number' => $meta['order_number'] ?? null,
                    'customer_name' => $meta['customer_name'] ?? null,
                    'total' => $meta['total'] ?? null,
                ]);

                if ($response->successful()) {
                    return ['sent' => true, 'message' => "WhatsApp Invoice image sent via Custom Gateway to +{$phoneBd}."];
                }

                return ['sent' => false, 'message' => "WhatsApp Webhook HTTP {$response->status()}: ".substr($response->body(), 0, 200)];
            }

            return ['sent' => false, 'message' => 'Unknown WhatsApp provider selected.'];
        } catch (\Throwable $e) {
            return ['sent' => false, 'message' => 'WhatsApp request error: '.$e->getMessage()];
        }
    }
}
