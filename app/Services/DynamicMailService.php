<?php

namespace App\Services;

use App\Mail\AdminNewOrderMail;
use App\Mail\CustomerOtpMail;
use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;

class DynamicMailService
{
    /**
     * Apply dynamic Gmail/SMTP configuration from Admin Settings if present.
     * Forces IPv4 (`source_ip = 0.0.0.0`) to prevent IPv6 "Network is unreachable" on shared/cloud hosts.
     *
     * @param  array<string, mixed>  $overrides
     */
    public function applyDynamicConfig(array $overrides = []): void
    {
        if (app()->environment('testing') && empty($overrides)) {
            return;
        }

        $username = trim((string) ($overrides['mail_username'] ?? Setting::get('mail_username', '')));
        $rawPassword = (string) ($overrides['mail_password'] ?? Setting::get('mail_password', ''));
        $password = preg_replace('/\s+/', '', trim($rawPassword)) ?? '';

        if ($username === '' || $password === '') {
            return;
        }

        $host = trim((string) ($overrides['mail_host'] ?? Setting::get('mail_host', 'smtp.gmail.com'))) ?: 'smtp.gmail.com';
        $port = (int) ($overrides['mail_port'] ?? Setting::get('mail_port', 587)) ?: 587;
        $encryption = trim((string) ($overrides['mail_encryption'] ?? Setting::get('mail_encryption', 'tls')));
        $fromAddress = trim((string) ($overrides['mail_from_address'] ?? Setting::get('mail_from_address', $username))) ?: $username;
        $fromName = trim((string) ($overrides['mail_from_name'] ?? Setting::get('mail_from_name', Setting::get('site_name', 'Moutoshi Handbag')))) ?: 'Moutoshi Handbag';

        $scheme = ($port === 465 || in_array(strtolower($encryption), ['ssl', 'smtps'], true)) ? 'smtps' : 'smtp';

        Config::set('mail.default', 'smtp');
        Config::set('mail.mailers.smtp.scheme', $scheme);
        Config::set('mail.mailers.smtp.host', $host);
        Config::set('mail.mailers.smtp.port', $port);
        Config::set('mail.mailers.smtp.username', $username);
        Config::set('mail.mailers.smtp.password', $password);
        Config::set('mail.mailers.smtp.source_ip', '0.0.0.0');
        Config::set('mail.mailers.smtp.timeout', 12);
        Config::set('mail.from.address', $fromAddress);
        Config::set('mail.from.name', $fromName);

        Mail::purge('smtp');
    }

    /**
     * Check whether real email delivery is configured (via Brevo API, Admin SMTP, or .env SMTP).
     */
    public function isSmtpConfigured(): bool
    {
        $provider = trim((string) Setting::get('mail_provider', 'smtp'));
        if ($provider === 'brevo') {
            $apiKey = trim((string) Setting::get('brevo_api_key', ''));
            $sender = trim((string) Setting::get('mail_username', Setting::get('mail_from_address', '')));

            return $apiKey !== '' && $sender !== '';
        }

        $adminUser = trim((string) Setting::get('mail_username', ''));
        $adminPass = trim((string) Setting::get('mail_password', ''));
        if ($adminUser !== '' && $adminPass !== '') {
            return true;
        }

        $mailer = (string) config('mail.default');
        $envUser = trim((string) config('mail.mailers.smtp.username', ''));
        $envPass = trim((string) config('mail.mailers.smtp.password', ''));

        return $mailer === 'smtp' && $envUser !== '' && $envPass !== '';
    }

    /**
     * Send a 6-digit OTP verification email to a customer.
     */
    public function sendOtp(string $email, string $code, int $expiryMinutes = 10): void
    {
        if (app()->environment('testing')) {
            Mail::to($email)->send(new CustomerOtpMail($code, $email, $expiryMinutes));

            return;
        }

        $provider = trim((string) Setting::get('mail_provider', 'smtp'));
        if ($provider === 'brevo') {
            $this->sendViaBrevoApi($email, $code, $expiryMinutes);

            return;
        }

        $this->sendViaSmtpWithFallback($email, $code, $expiryMinutes);
    }

    /**
     * Send an Order Confirmation HTML email to the customer (via Brevo HTTPS API or IPv4 SMTP).
     *
     * @return array{sent: bool, message: string}
     */
    public function sendOrderConfirmation(Order $order): array
    {
        $toEmail = trim((string) $order->customer_email);
        if ($toEmail === '' || ! filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return ['sent' => false, 'message' => 'No valid customer email provided.'];
        }

        $order->loadMissing('items');

        if (app()->environment('testing')) {
            Mail::to($toEmail)->send(new OrderConfirmationMail($order));

            return ['sent' => true, 'message' => "Order confirmation email sent to {$toEmail}."];
        }

        if (! $this->isSmtpConfigured()) {
            return ['sent' => false, 'message' => 'Email delivery is not configured in Admin Settings.'];
        }

        try {
            $provider = trim((string) Setting::get('mail_provider', 'smtp'));
            $subject = "Order Confirmed #{$order->order_number} — Moutoshi Handbag";
            $htmlContent = view('emails.order-confirmation', ['order' => $order])->render();

            if ($provider === 'brevo') {
                $this->sendRawHtmlViaBrevoApi($toEmail, $subject, $htmlContent);

                return ['sent' => true, 'message' => "Order confirmation sent via Brevo to {$toEmail}."];
            }

            $this->sendMailableViaSmtpWithFallback($toEmail, new OrderConfirmationMail($order));

            return ['sent' => true, 'message' => "Order confirmation sent via SMTP to {$toEmail}."];
        } catch (\Throwable $e) {
            return ['sent' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Send an instant New Order Alert HTML email to the store owner's Gmail (works even if customer gave no email).
     *
     * @return array{sent: bool, message: string}
     */
    public function sendAdminOrderAlert(Order $order): array
    {
        if (Setting::get('admin_order_email_enabled', '1') !== '1') {
            return ['sent' => false, 'message' => 'Admin order email alerts are disabled.'];
        }

        $adminEmail = trim((string) Setting::get('admin_order_email', ''));
        if ($adminEmail === '') {
            $adminEmail = trim((string) Setting::get('mail_username', ''));
        }
        if ($adminEmail === '' || ! filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            return ['sent' => false, 'message' => 'No valid admin notification email configured.'];
        }

        $order->loadMissing('items');

        if (app()->environment('testing')) {
            Mail::to($adminEmail)->send(new AdminNewOrderMail($order));

            return ['sent' => true, 'message' => "Admin order alert sent to {$adminEmail}."];
        }

        if (! $this->isSmtpConfigured()) {
            return ['sent' => false, 'message' => 'Email delivery is not configured in Admin Settings.'];
        }

        try {
            $provider = trim((string) Setting::get('mail_provider', 'smtp'));
            $subject = "New Order #{$order->order_number} (৳".number_format((float) $order->total, 0).") — {$order->customer_name}";
            $htmlContent = view('emails.admin-new-order', ['order' => $order])->render();

            if ($provider === 'brevo') {
                $this->sendRawHtmlViaBrevoApi($adminEmail, $subject, $htmlContent);

                return ['sent' => true, 'message' => "Admin alert sent via Brevo to {$adminEmail}."];
            }

            $this->sendMailableViaSmtpWithFallback($adminEmail, new AdminNewOrderMail($order));

            return ['sent' => true, 'message' => "Admin alert sent via SMTP to {$adminEmail}."];
        } catch (\Throwable $e) {
            return ['sent' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Test email connection from Admin Settings (supports Gmail SMTP IPv4 + 587/465 fallback and Brevo HTTP API).
     *
     * @param  array<string, mixed>  $overrides
     * @return array{success: bool, message: string}
     */
    public function testSmtpConnection(string $toEmail, array $overrides = []): array
    {
        $provider = trim((string) ($overrides['mail_provider'] ?? Setting::get('mail_provider', 'smtp')));

        if ($provider === 'brevo') {
            $apiKey = trim((string) ($overrides['brevo_api_key'] ?? Setting::get('brevo_api_key', '')));
            $sender = trim((string) ($overrides['mail_username'] ?? Setting::get('mail_username', '')));
            if ($apiKey === '' || $sender === '') {
                return [
                    'success' => false,
                    'message' => 'Please enter both your Sender Email Address and Brevo API Key.',
                ];
            }

            try {
                $this->sendViaBrevoApi($toEmail, '123456', 10, $overrides);

                return [
                    'success' => true,
                    'message' => "Test OTP email sent via Brevo HTTPS API to {$toEmail}! Check your Gmail inbox.",
                ];
            } catch (\Throwable $e) {
                return [
                    'success' => false,
                    'message' => 'Brevo API failed: '.$e->getMessage(),
                ];
            }
        }

        $username = trim((string) ($overrides['mail_username'] ?? Setting::get('mail_username', '')));
        $password = preg_replace('/\s+/', '', trim((string) ($overrides['mail_password'] ?? Setting::get('mail_password', '')))) ?? '';

        if ($username === '' || $password === '') {
            return [
                'success' => false,
                'message' => 'Please enter both your Sender Gmail Address and 16-Digit Google App Password before testing.',
            ];
        }

        try {
            $overrides['mail_username'] = $username;
            $overrides['mail_password'] = $password;
            $usedPort = $this->sendViaSmtpWithFallback($toEmail, '123456', 10, $overrides);

            return [
                'success' => true,
                'message' => "Test verification email sent successfully via IPv4 Port {$usedPort} to {$toEmail}! Check your Gmail inbox.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'SMTP connection failed (Port 587 & 465 both blocked or unreachable on this server): '.$e->getMessage().' — Tip: Switch Mail Provider above to "Brevo HTTPS API (Port 443)" which bypasses hosting SMTP firewalls.',
            ];
        }
    }

    /**
     * Send via SMTP over IPv4, automatically retrying alternate port (587 TLS <-> 465 SSL) on connection failure.
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function sendViaSmtpWithFallback(string $email, string $code, int $expiryMinutes, array $overrides = []): int
    {
        return $this->sendMailableViaSmtpWithFallback($email, new CustomerOtpMail($code, $email, $expiryMinutes), $overrides);
    }

    /**
     * Send any Mailable via SMTP over IPv4 with automatic port fallback (587 <-> 465).
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function sendMailableViaSmtpWithFallback(string $email, Mailable $mailable, array $overrides = []): int
    {
        $primaryPort = (int) ($overrides['mail_port'] ?? Setting::get('mail_port', 587)) ?: 587;
        $primaryEnc = trim((string) ($overrides['mail_encryption'] ?? Setting::get('mail_encryption', $primaryPort === 465 ? 'ssl' : 'tls')));

        $attempts = [
            ['port' => $primaryPort, 'encryption' => $primaryEnc],
            $primaryPort === 465
                ? ['port' => 587, 'encryption' => 'tls']
                : ['port' => 465, 'encryption' => 'ssl'],
        ];

        $lastException = null;

        foreach ($attempts as $attempt) {
            try {
                $this->applyDynamicConfig(array_merge($overrides, [
                    'mail_port' => $attempt['port'],
                    'mail_encryption' => $attempt['encryption'],
                ]));

                Mail::mailer('smtp')->to($email)->send($mailable);

                return $attempt['port'];
            } catch (\Throwable $e) {
                $lastException = $e;
                $msg = strtolower($e->getMessage());
                if (! str_contains($msg, 'could not be established') && ! str_contains($msg, 'timed out') && ! str_contains($msg, 'unreachable') && ! str_contains($msg, 'refused')) {
                    throw $e;
                }
            }
        }

        throw $lastException ?? new \RuntimeException('Unable to connect to SMTP server.');
    }

    /**
     * Send OTP email over HTTPS Port 443 via Brevo Transactional Email API (IPv4 forced, never blocked by SMTP firewalls).
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function sendViaBrevoApi(string $toEmail, string $code, int $expiryMinutes, array $overrides = []): void
    {
        $htmlContent = view('emails.customer-otp', [
            'code' => $code,
            'customerEmail' => $toEmail,
            'expiryMinutes' => $expiryMinutes,
        ])->render();

        $this->sendRawHtmlViaBrevoApi(
            $toEmail,
            "{$code} is your Moutoshi Handbag Login Verification Code",
            $htmlContent,
            $overrides
        );
    }

    /**
     * Send arbitrary HTML email via Brevo HTTPS API (Port 443, IPv4).
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function sendRawHtmlViaBrevoApi(string $toEmail, string $subject, string $htmlContent, array $overrides = []): void
    {
        $apiKey = trim((string) ($overrides['brevo_api_key'] ?? Setting::get('brevo_api_key', '')));
        $fromEmail = trim((string) ($overrides['mail_from_address'] ?? $overrides['mail_username'] ?? Setting::get('mail_from_address', Setting::get('mail_username', ''))));
        $fromName = trim((string) ($overrides['mail_from_name'] ?? Setting::get('mail_from_name', Setting::get('site_name', 'Moutoshi Handbag')))) ?: 'Moutoshi Handbag';

        if ($apiKey === '' || $fromEmail === '') {
            throw new \RuntimeException('Brevo API key or sender email is missing.');
        }

        $payload = json_encode([
            'sender' => [
                'name' => $fromName,
                'email' => $fromEmail,
            ],
            'to' => [
                ['email' => $toEmail],
            ],
            'subject' => $subject,
            'htmlContent' => $htmlContent,
        ]);

        $ch = curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'accept: application/json',
            'api-key: '.$apiKey,
            'content-type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $response = curl_exec($ch);
        $err = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($err) {
            throw new \RuntimeException('Network error calling Brevo API: '.$err);
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            $decoded = json_decode((string) $response, true);
            $apiMsg = $decoded['message'] ?? substr((string) $response, 0, 200);
            throw new \RuntimeException("Brevo HTTP {$httpCode}: {$apiMsg}");
        }
    }
}
