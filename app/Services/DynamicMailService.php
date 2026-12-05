<?php

namespace App\Services;

use App\Mail\CustomerOtpMail;
use App\Models\Setting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;

class DynamicMailService
{
    /**
     * Apply dynamic Gmail SMTP configuration from Admin Settings if present.
     * Preserves Laravel's testing/array mailer during automated tests.
     *
     * @param  array<string, mixed>  $overrides
     */
    public function applyDynamicConfig(array $overrides = []): void
    {
        if (app()->environment('testing') && empty($overrides)) {
            return;
        }

        $username = trim((string) ($overrides['mail_username'] ?? Setting::get('mail_username', '')));
        $password = trim((string) ($overrides['mail_password'] ?? Setting::get('mail_password', '')));

        if ($username === '' || $password === '') {
            return;
        }

        $host = trim((string) ($overrides['mail_host'] ?? Setting::get('mail_host', 'smtp.gmail.com'))) ?: 'smtp.gmail.com';
        $port = (int) ($overrides['mail_port'] ?? Setting::get('mail_port', 587)) ?: 587;
        $encryption = trim((string) ($overrides['mail_encryption'] ?? Setting::get('mail_encryption', 'tls')));
        $fromAddress = trim((string) ($overrides['mail_from_address'] ?? Setting::get('mail_from_address', $username))) ?: $username;
        $fromName = trim((string) ($overrides['mail_from_name'] ?? Setting::get('mail_from_name', Setting::get('site_name', 'Moutoshi Handbag')))) ?: 'Moutoshi Handbag';

        $scheme = match (strtolower($encryption)) {
            'ssl', 'smtps' => 'smtps',
            default => 'smtp',
        };

        Config::set('mail.default', 'smtp');
        Config::set('mail.mailers.smtp.scheme', $scheme);
        Config::set('mail.mailers.smtp.host', $host);
        Config::set('mail.mailers.smtp.port', $port);
        Config::set('mail.mailers.smtp.username', $username);
        Config::set('mail.mailers.smtp.password', $password);
        Config::set('mail.from.address', $fromAddress);
        Config::set('mail.from.name', $fromName);

        Mail::purge('smtp');
    }

    /**
     * Check whether real SMTP email delivery is configured (via Admin Settings or .env).
     */
    public function isSmtpConfigured(): bool
    {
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
        $this->applyDynamicConfig();
        Mail::to($email)->send(new CustomerOtpMail($code, $email, $expiryMinutes));
    }

    /**
     * Test Gmail SMTP connection from Admin Settings by sending a test OTP code.
     *
     * @param  array<string, mixed>  $overrides
     * @return array{success: bool, message: string}
     */
    public function testSmtpConnection(string $toEmail, array $overrides = []): array
    {
        try {
            $this->applyDynamicConfig($overrides);
            Mail::to($toEmail)->send(new CustomerOtpMail('123456', $toEmail, 10));

            return [
                'success' => true,
                'message' => "Test verification email sent successfully to {$toEmail}! Check your Gmail inbox.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'SMTP connection failed: '.$e->getMessage(),
            ];
        }
    }
}
