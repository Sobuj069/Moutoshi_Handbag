<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Services\AnalyticsService;
use App\Services\BlocklistService;
use App\Services\CouponService;
use App\Services\DynamicMailService;
use App\Services\MetaConversionsService;
use App\Services\SmsNotificationService;
use App\Services\WhatsAppNotificationService;
use App\Support\CustomHoodieHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        protected AnalyticsService $analyticsService,
        protected DynamicMailService $mailService,
        protected WhatsAppNotificationService $whatsAppService,
        protected SmsNotificationService $smsService,
        protected CouponService $couponService,
        protected BlocklistService $blocklistService,
        protected MetaConversionsService $metaCapi
    ) {}

    public function index(Request $request): View
    {
        $cart = session()->get('cart', []);
        $subtotal = collect($cart)->sum(fn ($item) => $item['price'] * $item['quantity']);
        $insideDhaka = (float) Setting::get('delivery_inside_dhaka', 80);
        $outsideDhaka = (float) Setting::get('delivery_outside_dhaka', 130);
        if ($insideDhaka <= 0 || $insideDhaka == 60) {
            $insideDhaka = 80.0;
            Setting::set('delivery_inside_dhaka', 80);
        }
        if ($outsideDhaka <= 0 || $outsideDhaka == 120) {
            $outsideDhaka = 130.0;
            Setting::set('delivery_outside_dhaka', 130);
        }
        Setting::set('free_delivery_threshold', 0);

        $metaInitiateEventId = null;
        if (! empty($cart)) {
            $this->analyticsService->recordCheckoutStart($request, $cart, (float) $subtotal);
            $metaInitiateEventId = $this->metaCapi->sendInitiateCheckout($request, $cart, (float) $subtotal);
        }

        $savedPhone = $this->resolveSavedPhone();
        $appliedCouponCode = (string) session()->get('applied_coupon_code', '');
        $appliedCouponDiscount = 0.0;
        if ($appliedCouponCode !== '' && ! empty($cart)) {
            $eval = $this->couponService->evaluate($appliedCouponCode, (float) $subtotal, (float) $insideDhaka);
            if ($eval['valid']) {
                $appliedCouponDiscount = $eval['discount'];
                $appliedCouponCode = (string) $eval['code'];
            } else {
                session()->forget('applied_coupon_code');
                $appliedCouponCode = '';
            }
        }

        return view('pages.checkout', compact(
            'cart',
            'subtotal',
            'insideDhaka',
            'outsideDhaka',
            'savedPhone',
            'appliedCouponCode',
            'appliedCouponDiscount',
            'metaInitiateEventId'
        ));
    }

    public function applyCoupon(Request $request): JsonResponse
    {
        $rawCode = trim((string) $request->input('coupon_code', ''));
        if ($request->boolean('remove') || $rawCode === '') {
            session()->forget('applied_coupon_code');

            return response()->json([
                'success' => true,
                'removed' => true,
                'code' => '',
                'discount' => 0,
                'message' => 'Coupon removed.',
            ]);
        }

        $cart = session()->get('cart', []);
        $subtotal = (float) collect($cart)->sum(fn ($item) => ((float) ($item['price'] ?? 0)) * ((int) ($item['quantity'] ?? 1)));
        $insideDhaka = (float) Setting::get('delivery_inside_dhaka', 80);
        $outsideDhaka = (float) Setting::get('delivery_outside_dhaka', 130);
        if ($insideDhaka <= 0 || $insideDhaka == 60) {
            $insideDhaka = 80.0;
        }
        if ($outsideDhaka <= 0 || $outsideDhaka == 120) {
            $outsideDhaka = 130.0;
        }
        $deliveryCharge = $request->input('city_zone') === 'outside_dhaka' ? $outsideDhaka : $insideDhaka;

        $eval = $this->couponService->evaluate($rawCode, $subtotal, $deliveryCharge);
        if (! $eval['valid']) {
            session()->forget('applied_coupon_code');

            return response()->json([
                'success' => false,
                'code' => '',
                'discount' => 0,
                'message' => $eval['message'],
            ], 422);
        }

        session()->put('applied_coupon_code', $eval['code']);

        return response()->json([
            'success' => true,
            'code' => $eval['code'],
            'discount' => $eval['discount'],
            'message' => $eval['message'],
        ]);
    }

    /**
     * Resolve customer phone from session (captured on Add-to-Cart) or logged-in customer account.
     */
    protected function resolveSavedPhone(): string
    {
        $sessionPhone = trim((string) session()->get('customer_phone', ''));
        if ($sessionPhone !== '') {
            return $sessionPhone;
        }

        if (Auth::check() && ! Auth::user()->is_admin && ! empty(Auth::user()->phone)) {
            return trim((string) Auth::user()->phone);
        }

        return '';
    }

    public function process(Request $request): RedirectResponse
    {
        $submittedPhone = trim((string) $request->input('customer_phone', ''));
        $effectivePhone = $submittedPhone !== '' ? $submittedPhone : $this->resolveSavedPhone();
        $request->merge(['customer_phone' => $effectivePhone]);

        $request->validate([
            'customer_name' => 'required|string|max:100',
            'customer_phone' => ['required', 'regex:/^(?:\+?88|01)?\d{9,11}$/'],
            'delivery_address' => 'required|string|max:500',
            'city_zone' => 'required|in:inside_dhaka,outside_dhaka',
            'division' => 'nullable|string|max:50',
            'customer_email' => 'nullable|email|max:150',
            'payment_method' => 'nullable|string|in:cash_on_delivery,bkash,nagad',
            'notes' => 'nullable|string|max:500',
        ]);

        session()->put('customer_phone', $effectivePhone);
        $this->analyticsService->captureCustomerPhone($request, $effectivePhone);

        if ($this->blocklistService->checkAndRecordHit($effectivePhone, $request->ip())) {
            return back()
                ->withInput()
                ->with('error', 'We are unable to process this order right now. Please contact our support hotline for assistance.');
        }

        $cart = session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('shop.index')->with('error', 'Your cart is empty.');
        }

        $subtotal = collect($cart)->sum(fn ($item) => $item['price'] * $item['quantity']);
        $insideDhaka = (float) Setting::get('delivery_inside_dhaka', 80);
        $outsideDhaka = (float) Setting::get('delivery_outside_dhaka', 130);
        if ($insideDhaka <= 0 || $insideDhaka == 60) {
            $insideDhaka = 80.0;
        }
        if ($outsideDhaka <= 0 || $outsideDhaka == 120) {
            $outsideDhaka = 130.0;
        }

        $deliveryCharge = ($request->city_zone === 'inside_dhaka') ? $insideDhaka : $outsideDhaka;

        $requestedCoupon = trim((string) $request->input('coupon_code', (string) session()->get('applied_coupon_code', '')));
        $discount = 0.0;
        $appliedCoupon = null;
        if ($requestedCoupon !== '') {
            $eval = $this->couponService->evaluate($requestedCoupon, (float) $subtotal, (float) $deliveryCharge);
            if ($eval['valid'] && $eval['coupon']) {
                $discount = $eval['discount'];
                $appliedCoupon = $eval['coupon'];
            }
        }

        $total = max(0.0, ($subtotal + $deliveryCharge) - $discount);
        $orderNumber = 'MH-'.strtoupper(Str::random(2)).rand(1000, 9999);

        $customerEmail = $request->filled('customer_email')
            ? trim((string) $request->customer_email)
            : ((Auth::check() && ! Auth::user()->is_admin) ? Auth::user()->email : null);

        $order = Order::create([
            'order_number' => $orderNumber,
            'customer_name' => $request->customer_name,
            'customer_phone' => $request->customer_phone,
            'customer_email' => $customerEmail,
            'customer_ip' => $request->ip(),
            'delivery_address' => $request->delivery_address,
            'city_zone' => $request->city_zone,
            'delivery_charge' => $deliveryCharge,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'coupon_code' => $appliedCoupon?->code,
            'total' => $total,
            'payment_method' => $request->payment_method ?? 'cash_on_delivery',
            'payment_status' => 'pending',
            'order_status' => 'pending',
            'notes' => $request->notes,
        ]);

        if ($appliedCoupon) {
            $appliedCoupon->increment('used_count');
        }

        foreach ($cart as $item) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item['product_id'] ?? null,
                'product_name' => $item['title'],
                'variant_name' => $item['variant'] ?? null,
                'custom_text' => $item['custom_text'] ?? null,
                'customization_json' => $item['customization'] ?? null,
                'price' => $item['price'],
                'quantity' => $item['quantity'],
                'total' => $item['price'] * $item['quantity'],
                'image_url' => $item['image'] ?? null,
            ]);
        }

        session()->forget(['cart', 'applied_coupon_code']);
        $this->analyticsService->recordPurchase($request, $order);
        $metaPurchaseEventId = $this->metaCapi->sendPurchase($request, $order);

        $notifications = $this->dispatchOrderNotifications($order);

        return redirect()
            ->route('order.success', $order->order_number)
            ->with('order_notifications', $notifications)
            ->with('meta_purchase_event', [
                'event_id' => $metaPurchaseEventId,
                'order_number' => $order->order_number,
                'value' => (float) $order->total,
                'num_items' => (int) $order->items()->sum('quantity'),
                'content_ids' => $order->items()->pluck('product_id')->filter()->map(fn ($id): string => (string) $id)->values()->all(),
            ]);
    }

    public function quickOrder(Request $request): RedirectResponse
    {
        $submittedPhone = trim((string) $request->input('customer_phone', ''));
        $effectivePhone = $submittedPhone !== '' ? $submittedPhone : $this->resolveSavedPhone();
        $request->merge(['customer_phone' => $effectivePhone]);

        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'variant' => 'nullable|string|max:250',
            'custom_text' => 'nullable|string|max:40',
            'custom_size' => 'nullable|string|max:20',
            'custom_color' => 'nullable|string|max:50',
            'custom_placement' => 'nullable|string|max:40',
            'custom_font' => 'nullable|string|max:40',
            'custom_text_color' => 'nullable|string|max:40',
            'customer_name' => 'required|string|max:100',
            'customer_phone' => ['required', 'regex:/^(?:\+?88|01)?\d{9,11}$/'],
            'customer_email' => 'nullable|email|max:150',
            'delivery_address' => 'required|string|max:500',
            'city_zone' => 'required|in:inside_dhaka,outside_dhaka',
            'notes' => 'nullable|string|max:500',
        ]);

        session()->put('customer_phone', $effectivePhone);
        $this->analyticsService->captureCustomerPhone($request, $effectivePhone);

        if ($this->blocklistService->checkAndRecordHit($effectivePhone, $request->ip())) {
            return back()
                ->withInput()
                ->with('error', 'We are unable to process this order right now. Please contact our support hotline for assistance.');
        }

        $product = Product::findOrFail($request->product_id);
        $quantity = (int) $request->quantity;
        $subtotal = $product->price * $quantity;

        $insideDhaka = (float) Setting::get('delivery_inside_dhaka', 80);
        $outsideDhaka = (float) Setting::get('delivery_outside_dhaka', 130);
        $deliveryCharge = ($request->city_zone === 'inside_dhaka') ? $insideDhaka : $outsideDhaka;

        $total = $subtotal + $deliveryCharge;
        $orderNumber = 'MH-'.strtoupper(Str::random(2)).rand(1000, 9999);

        $customerEmail = $request->filled('customer_email')
            ? trim((string) $request->customer_email)
            : ((Auth::check() && ! Auth::user()->is_admin) ? Auth::user()->email : null);

        $order = Order::create([
            'order_number' => $orderNumber,
            'customer_name' => $request->customer_name,
            'customer_phone' => $request->customer_phone,
            'customer_email' => $customerEmail,
            'customer_ip' => $request->ip(),
            'delivery_address' => $request->delivery_address,
            'city_zone' => $request->city_zone,
            'delivery_charge' => $deliveryCharge,
            'subtotal' => $subtotal,
            'discount' => 0.00,
            'total' => $total,
            'payment_method' => 'cash_on_delivery',
            'payment_status' => 'pending',
            'order_status' => 'pending',
            'notes' => $request->notes,
        ]);

        $resolvedCustom = CustomHoodieHelper::resolve($request->only([
            'variant',
            'custom_text',
            'custom_size',
            'custom_color',
            'custom_placement',
            'custom_font',
            'custom_text_color',
        ]), $product->variants->first()?->name ?? '');

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->title,
            'variant_name' => $resolvedCustom['variant'] !== 'Default' ? $resolvedCustom['variant'] : $request->variant,
            'custom_text' => $resolvedCustom['custom_text'],
            'customization_json' => $resolvedCustom['customization'],
            'price' => $product->price,
            'quantity' => $quantity,
            'total' => $subtotal,
            'image_url' => $product->primary_image_url,
        ]);

        $this->analyticsService->recordPurchase($request, $order);
        $metaPurchaseEventId = $this->metaCapi->sendPurchase($request, $order);

        $notifications = $this->dispatchOrderNotifications($order);

        return redirect()
            ->route('order.success', $order->order_number)
            ->with('order_notifications', $notifications)
            ->with('meta_purchase_event', [
                'event_id' => $metaPurchaseEventId,
                'order_number' => $order->order_number,
                'value' => (float) $order->total,
                'num_items' => $quantity,
                'content_ids' => [(string) $product->id],
            ]);
    }

    /**
     * Dispatch automatic Email (customer + admin), Phone SMS (customer + admin), and WhatsApp confirmations for a newly placed order.
     *
     * @return array{email: array{sent: bool, message: string}, admin_email: array{sent: bool, message: string}, sms: array{sent: bool, message: string}, whatsapp: array{sent: bool, message: string}}
     */
    protected function dispatchOrderNotifications(Order $order): array
    {
        $emailResult = ['sent' => false, 'message' => 'No customer email provided.'];
        $adminEmailResult = ['sent' => false, 'message' => 'Admin email alert not configured.'];
        $smsResult = ['sent' => false, 'message' => 'SMS gateway not configured.'];
        $whatsappResult = ['sent' => false, 'message' => 'WhatsApp not configured.'];

        try {
            $emailResult = $this->mailService->sendOrderConfirmation($order);
            if (! $emailResult['sent'] && $order->customer_email) {
                Log::warning("Order #{$order->order_number} confirmation email failed: {$emailResult['message']}");
            }
        } catch (\Throwable $e) {
            Log::warning("Order #{$order->order_number} email exception: {$e->getMessage()}");
        }

        try {
            $adminEmailResult = $this->mailService->sendAdminOrderAlert($order);
        } catch (\Throwable $e) {
            Log::warning("Order #{$order->order_number} admin email exception: {$e->getMessage()}");
        }

        try {
            $smsResult = $this->smsService->sendOrderConfirmation($order);
            if (! $smsResult['sent'] && $this->smsService->isConfigured()) {
                Log::warning("Order #{$order->order_number} SMS notification failed: {$smsResult['message']}");
            }
            $this->smsService->sendAdminOrderAlert($order);
        } catch (\Throwable $e) {
            Log::warning("Order #{$order->order_number} SMS exception: {$e->getMessage()}");
        }

        try {
            $whatsappResult = $this->whatsAppService->sendOrderConfirmation($order);
            if (! $whatsappResult['sent'] && $this->whatsAppService->isConfigured()) {
                Log::warning("Order #{$order->order_number} WhatsApp notification failed: {$whatsappResult['message']}");
            }
            $this->whatsAppService->sendAdminOrderAlert($order);
        } catch (\Throwable $e) {
            Log::warning("Order #{$order->order_number} WhatsApp exception: {$e->getMessage()}");
        }

        return [
            'email' => $emailResult,
            'admin_email' => $adminEmailResult,
            'sms' => $smsResult,
            'whatsapp' => $whatsappResult,
        ];
    }
}
