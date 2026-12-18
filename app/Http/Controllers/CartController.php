<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use App\Services\AnalyticsService;
use App\Services\MetaConversionsService;
use App\Support\CustomHoodieHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    public function __construct(
        protected AnalyticsService $analyticsService,
        protected MetaConversionsService $metaCapi
    ) {}

    /**
     * Resolve the customer's previously saved phone number from session or customer account.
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

    /**
     * Normalize Bangladeshi mobile number input (strips spaces, dashes, optional +88/88 prefix).
     */
    protected function normalizePhoneInput(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', trim($raw)) ?? '';

        if (str_starts_with($digits, '8801') && strlen($digits) === 13) {
            return substr($digits, 2);
        }

        return $digits;
    }

    public function savePhone(Request $request): JsonResponse
    {
        $cleanPhone = $this->normalizePhoneInput((string) $request->input('customer_phone', ''));
        $request->merge(['customer_phone' => $cleanPhone]);

        $request->validate([
            'customer_phone' => ['required', 'regex:/^01[3-9]\d{8}$/'],
        ], [
            'customer_phone.required' => 'Please enter your mobile number (e.g. 017XXXXXXXX).',
            'customer_phone.regex' => 'Please enter a valid 11-digit Bangladeshi mobile number (e.g. 017XXXXXXXX).',
        ]);

        session()->put('customer_phone', $cleanPhone);
        $this->analyticsService->captureCustomerPhone($request, $cleanPhone);

        return response()->json([
            'success' => true,
            'customer_phone' => $cleanPhone,
        ]);
    }

    public function index()
    {
        $cart = session()->get('cart', []);
        $freeShippingThreshold = (float) Setting::get('free_delivery_threshold', 0);
        $subtotal = collect($cart)->sum(fn ($item) => $item['price'] * $item['quantity']);

        return view('pages.cart', compact('cart', 'subtotal', 'freeShippingThreshold'));
    }

    public function data()
    {
        $cart = session()->get('cart', []);
        $items = array_values($cart);
        $subtotal = collect($items)->sum(fn ($item) => $item['price'] * $item['quantity']);
        $count = collect($items)->sum('quantity');
        $freeShippingThreshold = (float) Setting::get('free_delivery_threshold', 0);

        return response()->json([
            'items' => $items,
            'count' => $count,
            'subtotal' => $subtotal,
            'freeShippingThreshold' => $freeShippingThreshold,
            'customer_phone' => $this->resolveSavedPhone(),
        ]);
    }

    public function add(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'nullable|integer|min:1',
            'variant' => 'nullable|string|max:250',
            'customer_phone' => 'nullable|string|max:30',
            'custom_text' => 'nullable|string|max:40',
            'custom_size' => 'nullable|string|max:20',
            'custom_color' => 'nullable|string|max:50',
            'custom_placement' => 'nullable|string|max:40',
            'custom_font' => 'nullable|string|max:40',
            'custom_text_color' => 'nullable|string|max:40',
        ]);

        if ($request->filled('customer_phone')) {
            $cleanPhone = $this->normalizePhoneInput((string) $request->input('customer_phone'));
            if (preg_match('/^01[3-9]\d{8}$/', $cleanPhone)) {
                session()->put('customer_phone', $cleanPhone);
                $this->analyticsService->captureCustomerPhone($request, $cleanPhone);
            }
        }

        $product = Product::findOrFail($request->product_id);
        $quantity = (int) ($request->quantity ?? 1);
        $fallbackVariant = $product->variants->first()?->name ?? 'Default';
        $resolved = CustomHoodieHelper::resolve($request->only([
            'variant',
            'custom_text',
            'custom_size',
            'custom_color',
            'custom_placement',
            'custom_font',
            'custom_text_color',
        ]), $fallbackVariant);

        $variant = $resolved['variant'];
        $customText = $resolved['custom_text'];
        $customization = $resolved['customization'];

        $cart = session()->get('cart', []);
        $cartKey = $product->id.'_'.md5($variant.'|'.json_encode($customization));

        if (isset($cart[$cartKey])) {
            $cart[$cartKey]['quantity'] += $quantity;
        } else {
            $cart[$cartKey] = [
                'cart_key' => $cartKey,
                'product_id' => $product->id,
                'title' => $product->title,
                'slug' => $product->slug,
                'price' => (float) $product->price,
                'compare_at_price' => (float) $product->compare_at_price,
                'image' => $product->primary_image_url,
                'variant' => $variant,
                'custom_text' => $customText,
                'customization' => $customization,
                'quantity' => $quantity,
            ];
        }

        session()->put('cart', $cart);
        $this->analyticsService->recordAddToCart($request, $product, $quantity, $variant, $cart);
        $metaEventId = $this->metaCapi->sendAddToCart($request, $product, $quantity);

        $items = array_values($cart);
        $subtotal = collect($items)->sum(fn ($item) => $item['price'] * $item['quantity']);
        $count = collect($items)->sum('quantity');

        return response()->json([
            'success' => true,
            'message' => 'Product added to cart!',
            'items' => $items,
            'count' => $count,
            'subtotal' => $subtotal,
            'meta_event_id' => $metaEventId,
            'added_product' => [
                'id' => (string) $product->id,
                'name' => $product->title,
                'value' => round((float) $product->price * $quantity, 2),
                'quantity' => $quantity,
            ],
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'cart_key' => 'required|string',
            'quantity' => 'required|integer|min:0',
        ]);

        $cart = session()->get('cart', []);
        $cartKey = $request->cart_key;

        if (isset($cart[$cartKey])) {
            if ($request->quantity <= 0) {
                unset($cart[$cartKey]);
            } else {
                $cart[$cartKey]['quantity'] = $request->quantity;
            }
            session()->put('cart', $cart);
            $this->analyticsService->syncCartSnapshot($request, $cart);
        }

        $items = array_values($cart);
        $subtotal = collect($items)->sum(fn ($item) => $item['price'] * $item['quantity']);
        $count = collect($items)->sum('quantity');

        return response()->json([
            'success' => true,
            'items' => $items,
            'count' => $count,
            'subtotal' => $subtotal,
        ]);
    }

    public function clear(Request $request)
    {
        session()->forget('cart');
        $this->analyticsService->syncCartSnapshot($request, []);

        return redirect()->route('cart.index')->with('success', 'Cart cleared.');
    }
}
