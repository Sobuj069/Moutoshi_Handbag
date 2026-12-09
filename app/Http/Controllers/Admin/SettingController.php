<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FacebookSyncLog;
use App\Models\Setting;
use App\Services\DynamicMailService;
use App\Services\FacebookPageSyncService;
use App\Services\FraudCheckerService;
use App\Services\MetaConversionsService;
use App\Services\PathaoService;
use App\Services\PrintDesignService;
use App\Services\ProductAiImportService;
use App\Services\SmsNotificationService;
use App\Services\WhatsAppNotificationService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $fbSyncLogs = FacebookSyncLog::with('product')->latest()->take(10)->get();
        $invoiceDesign = PrintDesignService::getInvoiceDesign();
        $labelDesign = PrintDesignService::getLabelDesign();

        return view('admin.settings.index', compact('settings', 'fbSyncLogs', 'invoiceDesign', 'labelDesign'));
    }

    public function update(Request $request)
    {
        $keys = [
            'site_name',
            'site_tagline',
            'phone',
            'email',
            'address',
            'announcement_1',
            'announcement_2',
            'announcement_3',
            'delivery_inside_dhaka',
            'delivery_outside_dhaka',
            'free_delivery_threshold',
            'facebook_url',
            'instagram_url',
            'messenger_url',
            'tiktok_url',
            'youtube_url',
            'logo',
            // Pathao API Configuration
            'pathao_environment',
            'pathao_client_id',
            'pathao_client_secret',
            'pathao_client_email',
            'pathao_client_password',
            'pathao_store_id',
            // Google Gemini AI Key
            'gemini_api_key',
            // Facebook Auto-Sync Settings
            'fb_app_id',
            'fb_app_secret',
            'fb_page_id',
            'fb_page_access_token',
            'fb_webhook_verify_token',
            'fb_filter_mode',
            'fb_default_status',
            // Fraud Checker Settings (Direct Steadfast, Pathao, FraudBD & BD Courier)
            'bdcourier_api_key',
            'fraudbd_api_key',
            'steadfast_api_key',
            'steadfast_secret_key',
            // Gmail / SMTP & Brevo Email Verification Settings
            'mail_provider',
            'brevo_api_key',
            'mail_host',
            'mail_port',
            'mail_encryption',
            'mail_username',
            'mail_password',
            'mail_from_address',
            'mail_from_name',
            'admin_order_email',
            'admin_order_phone',
            // Automatic Phone SMS Gateway Settings
            'sms_provider',
            'sms_api_key',
            'sms_device_id',
            'sms_sender_id',
            'sms_webhook_url',
            // WhatsApp Automatic Order Notification Settings
            'whatsapp_provider',
            'whatsapp_phone_number_id',
            'whatsapp_access_token',
            'whatsapp_template_name',
            'whatsapp_template_lang',
            'whatsapp_instance_id',
            'whatsapp_token',
            'whatsapp_webhook_url',
            'whatsapp_webhook_token',
            // Meta Pixel & Conversions API (Server-Side CAPI)
            'seo_fb_pixel_id',
            'meta_capi_access_token',
            'meta_capi_test_event_code',
        ];

        foreach ($keys as $key) {
            if ($request->has($key)) {
                Setting::set($key, $request->input($key));
            }
        }

        if ($request->has('fb_settings_present')) {
            Setting::set('fb_sync_enabled', $request->boolean('fb_sync_enabled') ? '1' : '0');
        }

        if ($request->has('wa_settings_present')) {
            Setting::set('whatsapp_enabled', $request->boolean('whatsapp_enabled') ? '1' : '0');
        }

        if ($request->has('sms_settings_present')) {
            Setting::set('sms_enabled', $request->boolean('sms_enabled') ? '1' : '0');
        }

        if ($request->has('admin_alert_settings_present')) {
            Setting::set('admin_order_email_enabled', $request->boolean('admin_order_email_enabled') ? '1' : '0');
        }

        if ($request->has('fraud_settings_present')) {
            Setting::set('pathao_fraud_check_enabled', $request->boolean('pathao_fraud_check_enabled') ? '1' : '0');
        }

        if ($request->filled('invoice_design_json')) {
            $decodedInv = json_decode((string) $request->input('invoice_design_json'), true);
            if (is_array($decodedInv)) {
                PrintDesignService::saveInvoiceDesign($decodedInv);
            }
        }

        if ($request->filled('courier_label_design_json')) {
            $decodedLbl = json_decode((string) $request->input('courier_label_design_json'), true);
            if (is_array($decodedLbl)) {
                PrintDesignService::saveLabelDesign($decodedLbl);
            }
        }

        if ($request->hasFile('logo_file')) {
            $logoPath = $request->file('logo_file')->store('settings', 'public');
            Setting::set('logo', asset('storage/'.$logoPath));
        }

        return back()->with('success', 'Store, courier, and AI settings updated successfully.');
    }

    public function testGemini(Request $request, ProductAiImportService $aiService)
    {
        $key = $request->input('gemini_api_key', Setting::get('gemini_api_key'));
        $result = $aiService->testConnection($key);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($result);
        }

        if ($result['success']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message']);
    }

    public function testPathao(Request $request, PathaoService $pathaoService)
    {
        $credentials = [
            'environment' => $request->input('pathao_environment', Setting::get('pathao_environment', 'sandbox')),
            'client_id' => $request->input('pathao_client_id', Setting::get('pathao_client_id')),
            'client_secret' => $request->input('pathao_client_secret', Setting::get('pathao_client_secret')),
            'email' => $request->input('pathao_client_email', Setting::get('pathao_client_email')),
            'password' => $request->input('pathao_client_password', Setting::get('pathao_client_password')),
        ];

        $result = $pathaoService->testConnection($credentials);

        if ($result['success']) {
            Setting::set('pathao_environment', $credentials['environment']);
            Setting::set('pathao_client_id', $credentials['client_id']);
            Setting::set('pathao_client_secret', $credentials['client_secret']);
            Setting::set('pathao_client_email', $credentials['email']);
            Setting::set('pathao_client_password', $credentials['password']);
            if ($request->filled('pathao_store_id')) {
                Setting::set('pathao_store_id', $request->input('pathao_store_id'));
            } elseif (! Setting::get('pathao_store_id') && ! empty($result['stores'][0]['store_id'])) {
                Setting::set('pathao_store_id', (string) $result['stores'][0]['store_id']);
            }
            $result['message'] = ($result['message'] ?? 'Connected').' (Credentials saved!)';
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($result);
        }

        if ($result['success']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message']);
    }

    public function testFacebook(Request $request, FacebookPageSyncService $fbService)
    {
        $result = $fbService->testConnection([
            'app_id' => $request->input('fb_app_id'),
            'app_secret' => $request->input('fb_app_secret'),
            'page_id' => $request->input('fb_page_id'),
            'page_access_token' => $request->input('fb_page_access_token'),
        ]);

        return response()->json($result);
    }

    public function exchangeFacebookToken(Request $request, FacebookPageSyncService $fbService)
    {
        $request->validate([
            'user_token' => 'required|string',
            'fb_app_id' => 'required|string',
            'fb_app_secret' => 'required|string',
            'fb_page_id' => 'nullable|string',
        ]);

        $result = $fbService->exchangeForNeverExpiringToken(
            $request->input('user_token'),
            $request->input('fb_app_id'),
            $request->input('fb_app_secret'),
            (string) $request->input('fb_page_id', '')
        );

        if ($result['success']) {
            Setting::set('fb_app_id', $request->input('fb_app_id'));
            Setting::set('fb_app_secret', $request->input('fb_app_secret'));
            Setting::set('fb_page_id', $result['page_id']);
            Setting::set('fb_page_access_token', $result['page_access_token']);
        }

        return response()->json($result);
    }

    public function testFraudChecker(Request $request, FraudCheckerService $fraudChecker)
    {
        $bdCourierKey = trim((string) $request->input('bdcourier_api_key', Setting::get('bdcourier_api_key', '')));
        $fraudBdKey = trim((string) $request->input('fraudbd_api_key', Setting::get('fraudbd_api_key', '')));
        $steadfastKey = trim((string) $request->input('steadfast_api_key', Setting::get('steadfast_api_key', '')));
        $steadfastSecret = trim((string) $request->input('steadfast_secret_key', Setting::get('steadfast_secret_key', '')));
        $pathaoEmail = trim((string) $request->input('pathao_client_email', Setting::get('pathao_client_email', '')));
        $pathaoPassword = trim((string) $request->input('pathao_client_password', Setting::get('pathao_client_password', '')));
        $pathaoFraudEnabled = $request->has('pathao_fraud_check_enabled')
            ? ($request->boolean('pathao_fraud_check_enabled') ? '1' : '0')
            : (string) Setting::get('pathao_fraud_check_enabled', '1');
        $phone = trim((string) $request->input('phone', '01712345678'));

        $overrides = [
            'bdcourier_api_key' => $bdCourierKey,
            'fraudbd_api_key' => $fraudBdKey,
            'steadfast_api_key' => $steadfastKey,
            'steadfast_secret_key' => $steadfastSecret,
            'pathao_client_email' => $pathaoEmail,
            'pathao_client_password' => $pathaoPassword,
            'pathao_fraud_check_enabled' => $pathaoFraudEnabled,
        ];

        $report = $fraudChecker->check($phone, true, $bdCourierKey, $overrides);

        if ($report['courier_api']['success'] ?? false) {
            if ($bdCourierKey !== '') {
                Setting::set('bdcourier_api_key', $bdCourierKey);
            }
            if ($fraudBdKey !== '') {
                Setting::set('fraudbd_api_key', $fraudBdKey);
            }
            if ($steadfastKey !== '' && $steadfastSecret !== '') {
                Setting::set('steadfast_api_key', $steadfastKey);
                Setting::set('steadfast_secret_key', $steadfastSecret);
            }
            Setting::set('pathao_fraud_check_enabled', $pathaoFraudEnabled);
            $report['api_saved'] = true;
        }

        return response()->json($report);
    }

    public function testMail(Request $request, DynamicMailService $mailService)
    {
        $request->validate([
            'test_email' => 'required|email',
        ]);

        $overrides = [
            'mail_provider' => $request->input('mail_provider', 'smtp'),
            'brevo_api_key' => $request->input('brevo_api_key'),
            'mail_host' => $request->input('mail_host', 'smtp.gmail.com'),
            'mail_port' => $request->input('mail_port', 587),
            'mail_encryption' => $request->input('mail_encryption', 'tls'),
            'mail_username' => $request->input('mail_username'),
            'mail_password' => $request->input('mail_password'),
            'mail_from_address' => $request->input('mail_from_address', $request->input('mail_username')),
            'mail_from_name' => $request->input('mail_from_name', 'Moutoshi Handbag'),
        ];

        $result = $mailService->testSmtpConnection((string) $request->input('test_email'), $overrides);

        if ($result['success']) {
            foreach ($overrides as $k => $v) {
                if ($v !== null) {
                    Setting::set($k, (string) $v);
                }
            }
            $result['message'] .= ' (Email settings saved!)';
        }

        return response()->json($result);
    }

    public function testWhatsApp(Request $request, WhatsAppNotificationService $whatsAppService)
    {
        $request->validate([
            'test_phone' => 'required|string|max:30',
        ]);

        $overrides = [
            'whatsapp_enabled' => '1',
            'whatsapp_provider' => $request->input('whatsapp_provider', 'meta_cloud'),
            'whatsapp_phone_number_id' => $request->input('whatsapp_phone_number_id'),
            'whatsapp_access_token' => $request->input('whatsapp_access_token'),
            'whatsapp_template_name' => $request->input('whatsapp_template_name'),
            'whatsapp_template_lang' => $request->input('whatsapp_template_lang', 'en_US'),
            'whatsapp_instance_id' => $request->input('whatsapp_instance_id'),
            'whatsapp_token' => $request->input('whatsapp_token'),
            'whatsapp_webhook_url' => $request->input('whatsapp_webhook_url'),
            'whatsapp_webhook_token' => $request->input('whatsapp_webhook_token'),
        ];

        $result = $whatsAppService->testConnection((string) $request->input('test_phone'), $overrides);

        if ($result['success']) {
            foreach ($overrides as $k => $v) {
                if ($v !== null) {
                    Setting::set($k, (string) $v);
                }
            }
            $result['message'] .= ' (WhatsApp settings saved & enabled!)';
        }

        return response()->json($result);
    }

    public function testMetaCapi(Request $request, MetaConversionsService $metaCapi)
    {
        $overrides = [
            'seo_fb_pixel_id' => trim((string) $request->input('seo_fb_pixel_id', Setting::get('seo_fb_pixel_id', ''))),
            'meta_capi_access_token' => trim((string) $request->input('meta_capi_access_token', Setting::get('meta_capi_access_token', ''))),
            'meta_capi_test_event_code' => trim((string) $request->input('meta_capi_test_event_code', Setting::get('meta_capi_test_event_code', ''))),
        ];

        $result = $metaCapi->testConnection($request, $overrides);

        if ($result['success']) {
            foreach ($overrides as $k => $v) {
                Setting::set($k, $v);
            }
            $result['message'] .= ' (Meta CAPI settings saved!)';
        }

        return response()->json($result);
    }

    public function testSms(Request $request, SmsNotificationService $smsService)
    {
        $toPhone = trim((string) $request->input('test_phone', ''));
        $overrides = [
            'sms_enabled' => '1',
            'sms_provider' => trim((string) $request->input('sms_provider', Setting::get('sms_provider', 'textbee'))),
            'sms_api_key' => trim((string) $request->input('sms_api_key', Setting::get('sms_api_key', ''))),
            'sms_device_id' => trim((string) $request->input('sms_device_id', Setting::get('sms_device_id', ''))),
            'sms_sender_id' => trim((string) $request->input('sms_sender_id', Setting::get('sms_sender_id', ''))),
            'sms_webhook_url' => trim((string) $request->input('sms_webhook_url', Setting::get('sms_webhook_url', ''))),
        ];

        $result = $smsService->testConnection($toPhone, $overrides);

        if ($result['success']) {
            foreach ($overrides as $k => $v) {
                Setting::set($k, $v);
            }
            $result['message'] .= ' (SMS settings saved & enabled!)';
        }

        return response()->json($result);
    }

    public function savePrintDesign(Request $request)
    {
        $invoiceInput = $request->input('invoice_design');
        $labelInput = $request->input('label_design');

        $savedInvoice = is_array($invoiceInput)
            ? PrintDesignService::saveInvoiceDesign($invoiceInput)
            : PrintDesignService::getInvoiceDesign();

        $savedLabel = is_array($labelInput)
            ? PrintDesignService::saveLabelDesign($labelInput)
            : PrintDesignService::getLabelDesign();

        return response()->json([
            'success' => true,
            'message' => 'Invoice & Courier Label design themes saved successfully!',
            'invoice_design' => $savedInvoice,
            'label_design' => $savedLabel,
        ]);
    }

    public function syncStorage(Request $request)
    {
        $source = storage_path('app/public');
        $destUploads = public_path('uploads');
        $destStorage = public_path('storage');

        if (! is_dir($source)) {
            $msg = 'Storage directory not found.';

            return $request->expectsJson() ? response()->json(['success' => false, 'message' => $msg]) : back()->with('error', $msg);
        }

        $copiedCount = 0;
        $copyRecursive = function ($src, $dst) use (&$copyRecursive, &$copiedCount) {
            $dir = @opendir($src);
            if (! $dir) {
                return;
            }
            @mkdir($dst, 0755, true);
            while (false !== ($file = readdir($dir))) {
                if ($file != '.' && $file != '..') {
                    if (is_dir($src.'/'.$file)) {
                        $copyRecursive($src.'/'.$file, $dst.'/'.$file);
                    } else {
                        if (@copy($src.'/'.$file, $dst.'/'.$file)) {
                            $copiedCount++;
                        }
                    }
                }
            }
            closedir($dir);
        };

        // 1. Copy to public/uploads
        $copyRecursive($source, $destUploads);

        // 2. If public/storage is not a link, copy directly to public/storage
        if (! is_link($destStorage)) {
            $copyRecursive($source, $destStorage);
        }

        $msg = 'Storage synchronization completed! All product images and banners are now directly accessible.';
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $msg, 'copied' => $copiedCount]);
        }

        return back()->with('success', $msg);
    }
}
