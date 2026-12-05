<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Services\AnalyticsService;
use App\Services\DynamicMailService;
use App\Services\WhatsAppNotificationService;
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
        protected WhatsAppNotificationService $whatsAppService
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

        if (! empty($cart)) {
            $this->analyticsService->recordCheckoutStart($request, $cart, (float) $subtotal);
        }

        $savedPhone = $this->resolveSavedPhone();

        return view('pages.checkout', compact('cart', 'subtotal', 'insideDhaka', 'outsideDhaka', 'savedPhone'));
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
            'delivery_address' => $request->delivery_address,
            'city_zone' => $request->city_zone,
            'delivery_charge' => $deliveryCharge,
            'subtotal' => $subtotal,
            'discount' => 0.00,
            'total' => $total,
            'payment_method' => $request->payment_method ?? 'cash_on_delivery',
            'payment_status' => 'pending',
            'order_status' => 'pending',
            'notes' => $request->notes,
        ]);

        foreach ($cart as $item) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item['product_id'] ?? null,
                'product_name' => $item['title'],
                'variant_name' => $item['variant'] ?? null,
                'price' => $item['price'],
                'quantity' => $item['quantity'],
                'total' => $item['price'] * $item['quantity'],
                'image_url' => $item['image'] ?? null,
            ]);
        }

        session()->forget('cart');
        $this->analyticsService->recordPurchase($request, $order);

        $notifications = $this->dispatchOrderNotifications($order);

        return redirect()
            ->route('order.success', $order->order_number)
            ->with('order_notifications', $notifications);
    }

    public function quickOrder(Request $request): RedirectResponse
    {
        $submittedPhone = trim((string) $request->input('customer_phone', ''));
        $effectivePhone = $submittedPhone !== '' ? $submittedPhone : $this->resolveSavedPhone();
        $request->merge(['customer_phone' => $effectivePhone]);

        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'variant' => 'nullable|string',
            'customer_name' => 'required|string|max:100',
            'customer_phone' => ['required', 'regex:/^(?:\+?88|01)?\d{9,11}$/'],
            'customer_email' => 'nullable|email|max:150',
            'delivery_address' => 'required|string|max:500',
            'city_zone' => 'required|in:inside_dhaka,outside_dhaka',
            'notes' => 'nullable|string|max:500',
        ]);

        session()->put('customer_phone', $effectivePhone);
        $this->analyticsService->captureCustomerPhone($request, $effectivePhone);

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

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->title,
            'variant_name' => $request->variant,
            'price' => $product->price,
            'quantity' => $quantity,
            'total' => $subtotal,
            'image_url' => $product->primary_image_url,
        ]);

        $this->analyticsService->recordPurchase($request, $order);

        $notifications = $this->dispatchOrderNotifications($order);

        return redirect()
            ->route('order.success', $order->order_number)
            ->with('order_notifications', $notifications);
    }

    /**
     * Dispatch automatic Email and WhatsApp confirmations for a newly placed order.
     *
     * @return array{email: array{sent: bool, message: string}, whatsapp: array{sent: bool, message: string}}
     */
    protected function dispatchOrderNotifications(Order $order): array
    {
        $emailResult = ['sent' => false, 'message' => 'No customer email provided.'];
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
            $whatsappResult = $this->whatsAppService->sendOrderConfirmation($order);
            if (! $whatsappResult['sent'] && $this->whatsAppService->isConfigured()) {
                Log::warning("Order #{$order->order_number} WhatsApp notification failed: {$whatsappResult['message']}");
            }
        } catch (\Throwable $e) {
            Log::warning("Order #{$order->order_number} WhatsApp exception: {$e->getMessage()}");
        }

        return [
            'email' => $emailResult,
            'whatsapp' => $whatsappResult,
        ];
    }
}
