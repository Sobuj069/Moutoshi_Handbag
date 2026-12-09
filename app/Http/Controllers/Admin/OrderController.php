<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Services\FraudCheckerService;
use App\Services\PathaoService;
use App\Services\PrintDesignService;
use App\Services\WhatsAppNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request, WhatsAppNotificationService $whatsAppService)
    {
        $query = Order::with('items')->latest();

        if ($request->filled('status')) {
            $query->where('order_status', $request->status);
        }

        if ($request->filled('courier')) {
            if ($request->courier === 'pathao') {
                $query->whereNotNull('consignment_id');
            } elseif ($request->courier === 'unassigned') {
                $query->whereNull('consignment_id');
            }
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $normalizedCode = ltrim($q, '#');
            $query->where(function ($b) use ($q, $normalizedCode) {
                $b->where('order_number', 'like', "%{$normalizedCode}%")
                    ->orWhere('customer_name', 'like', "%{$q}%")
                    ->orWhere('customer_phone', 'like', "%{$q}%")
                    ->orWhere('consignment_id', 'like', "%{$normalizedCode}%")
                    ->orWhereHas('items.product', function ($prod) use ($normalizedCode) {
                        $prod->where('barcode', 'like', "%{$normalizedCode}%")
                            ->orWhere('sku', 'like', "%{$normalizedCode}%");
                    });
            });
        }

        $orders = $query->paginate(15)->withQueryString();
        $whatsAppApiConfigured = $whatsAppService->isConfigured();
        $orderWhatsAppData = $orders->getCollection()
            ->mapWithKeys(fn (Order $order): array => [
                $order->id => $whatsAppService->buildBulkOrderPayload($order),
            ]);

        return view('admin.orders.index', compact('orders', 'whatsAppApiConfigured', 'orderWhatsAppData'));
    }

    public function bulkWhatsApp(Request $request, WhatsAppNotificationService $whatsAppService): JsonResponse
    {
        $validated = $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
            'custom_messages' => ['nullable', 'array'],
            'custom_messages.*' => ['nullable', 'string', 'max:4000'],
            'send_via_api' => ['nullable', 'boolean'],
        ]);

        $orderIds = array_values(array_unique(array_map('intval', $validated['order_ids'])));
        $customMessages = $validated['custom_messages'] ?? [];
        $ordersById = Order::with('items')
            ->whereIn('id', $orderIds)
            ->get()
            ->keyBy('id');

        $orderedOrders = collect($orderIds)
            ->map(fn (int $id) => $ordersById->get($id))
            ->filter();

        $wantApi = $request->boolean('send_via_api', true);

        if ($wantApi && $whatsAppService->isConfigured()) {
            $results = [];
            $sentCount = 0;
            $failedCount = 0;

            foreach ($orderedOrders as $order) {
                $customMsg = isset($customMessages[(string) $order->id])
                    ? (string) $customMessages[(string) $order->id]
                    : (isset($customMessages[$order->id]) ? (string) $customMessages[$order->id] : null);

                $sendResult = $whatsAppService->sendOrderConfirmation($order, [], $customMsg);
                $payload = $whatsAppService->buildBulkOrderPayload($order, $customMsg);

                if ($sendResult['sent']) {
                    $sentCount++;
                } else {
                    $failedCount++;
                }

                $results[] = [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer_name' => $order->customer_name,
                    'customer_phone' => $order->customer_phone,
                    'sent' => $sendResult['sent'],
                    'status_message' => $sendResult['message'],
                    'invoice_image_url' => $payload['invoice_image_url'],
                    'wa_url' => $payload['wa_chat_url'],
                ];
            }

            return response()->json([
                'success' => $sentCount > 0,
                'mode' => 'api',
                'sent_count' => $sentCount,
                'failed_count' => $failedCount,
                'results' => $results,
            ]);
        }

        $items = $orderedOrders->map(function (Order $order) use ($whatsAppService, $customMessages): array {
            $customMsg = isset($customMessages[(string) $order->id])
                ? (string) $customMessages[(string) $order->id]
                : (isset($customMessages[$order->id]) ? (string) $customMessages[$order->id] : null);

            return $whatsAppService->buildBulkOrderPayload($order, $customMsg);
        })->values()->all();

        return response()->json([
            'success' => true,
            'mode' => 'queue',
            'items' => $items,
        ]);
    }

    public function show(Order $order, PathaoService $pathaoService, FraudCheckerService $fraudChecker)
    {
        $order->load(['items.product']);
        $pathaoConfigured = $pathaoService->isConfigured();
        $pathaoStores = $pathaoConfigured ? $pathaoService->getStores() : [];
        $pathaoCities = $pathaoConfigured ? $pathaoService->getCities() : [];
        $fraudReport = $fraudChecker->check((string) $order->customer_phone);
        $catalogProducts = Product::orderBy('title')
            ->get(['id', 'title', 'price', 'primary_image'])
            ->map(fn ($p) => [
                'id' => $p->id,
                'title' => $p->title,
                'price' => (float) $p->price,
                'image_url' => $p->primary_image_url,
            ]);

        return view('admin.orders.show', compact('order', 'pathaoConfigured', 'pathaoStores', 'pathaoCities', 'catalogProducts', 'fraudReport'));
    }

    public function fraudCheck(Request $request, FraudCheckerService $fraudChecker)
    {
        $request->validate([
            'phone' => 'required|string|max:30',
            'fresh' => 'nullable|boolean',
        ]);

        $report = $fraudChecker->check(
            (string) $request->input('phone'),
            $request->boolean('fresh', true)
        );

        return response()->json($report);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'order_status' => 'required|in:pending,processing,shipped,delivered,cancelled',
            'payment_status' => 'nullable|in:pending,paid,failed',
        ]);

        $order->update([
            'order_status' => $request->order_status,
            'payment_status' => $request->payment_status ?? $order->payment_status,
        ]);

        return back()->with('success', "Order #{$order->order_number} status updated to {$request->order_status}.");
    }

    public function updateItems(Request $request, Order $order)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.product_name' => 'required|string|max:255',
            'items.*.variant_name' => 'nullable|string|max:120',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.image_url' => 'nullable|string|max:500',
            'delivery_charge' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($order, $validated) {
            $subtotal = 0;
            $order->items()->delete();

            foreach ($validated['items'] as $row) {
                $price = (float) $row['price'];
                $qty = (int) $row['quantity'];
                $lineTotal = $price * $qty;
                $subtotal += $lineTotal;

                $imageUrl = $row['image_url'] ?? null;
                if (empty($imageUrl) && ! empty($row['product_id'])) {
                    $product = Product::find($row['product_id']);
                    $imageUrl = $product?->primary_image_url;
                }

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $row['product_id'] ?: null,
                    'product_name' => $row['product_name'],
                    'variant_name' => $row['variant_name'] ?? null,
                    'price' => $price,
                    'quantity' => $qty,
                    'total' => $lineTotal,
                    'image_url' => $imageUrl,
                ]);
            }

            $deliveryCharge = (float) $validated['delivery_charge'];
            $discount = (float) ($validated['discount'] ?? 0);
            $total = max(0, $subtotal + $deliveryCharge - $discount);

            $order->update([
                'subtotal' => $subtotal,
                'delivery_charge' => $deliveryCharge,
                'discount' => $discount,
                'total' => $total,
            ]);
        });

        return back()->with('success', "Order #{$order->order_number} items and pricing updated.");
    }

    public function updateCustomer(Request $request, Order $order)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:120',
            'customer_phone' => 'required|string|max:30',
            'customer_email' => 'nullable|email|max:120',
            'delivery_address' => 'required|string|max:500',
            'city_zone' => 'required|in:inside_dhaka,outside_dhaka',
            'payment_method' => 'nullable|in:cash_on_delivery,bkash,nagad',
            'notes' => 'nullable|string|max:500',
        ]);

        $deliveryCharge = (float) $order->delivery_charge;
        if ($request->boolean('sync_zone_delivery_charge')) {
            $deliveryCharge = $validated['city_zone'] === 'inside_dhaka'
                ? (float) Setting::get('delivery_inside_dhaka', 80)
                : (float) Setting::get('delivery_outside_dhaka', 130);
        }

        $total = max(0, (float) $order->subtotal + $deliveryCharge - (float) $order->discount);

        $order->update([
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'],
            'customer_email' => $validated['customer_email'] ?? null,
            'delivery_address' => $validated['delivery_address'],
            'city_zone' => $validated['city_zone'],
            'payment_method' => $validated['payment_method'] ?? $order->payment_method,
            'notes' => $validated['notes'] ?? null,
            'delivery_charge' => $deliveryCharge,
            'total' => $total,
        ]);

        return back()->with('success', "Customer & delivery details for Order #{$order->order_number} updated.");
    }

    public function sendToPathao(Request $request, Order $order, PathaoService $pathaoService)
    {
        if ($order->isDispatchedToCourier()) {
            return back()->with('error', "Order #{$order->order_number} has already been sent to Pathao with Consignment ID: {$order->consignment_id}.");
        }

        $request->validate([
            'recipient_name' => 'nullable|string|max:100',
            'recipient_phone' => 'nullable|string|max:20',
            'recipient_address' => 'nullable|string|max:500',
            'recipient_city' => 'nullable|integer',
            'recipient_zone' => 'nullable|integer',
            'recipient_area' => 'nullable|integer',
            'item_weight' => 'nullable|numeric|min:0.5',
            'amount_to_collect' => 'nullable|numeric|min:0',
            'special_instruction' => 'nullable|string|max:300',
            'store_id' => 'nullable|integer',
        ]);

        $result = $pathaoService->createOrder($order, $request->all());

        if ($result['success']) {
            $order->update([
                'courier_name' => 'Pathao',
                'consignment_id' => $result['consignment_id'],
                'tracking_code' => $result['tracking_code'],
                'courier_status' => $result['courier_status'] ?? 'Pending',
                'courier_response' => $result['raw'] ?? null,
                'order_status' => ($order->order_status === 'pending') ? 'processing' : $order->order_status,
                'shipped_at' => now(),
            ]);

            return back()->with('success', "Order #{$order->order_number} dispatched to Pathao Courier successfully! Consignment ID: {$result['consignment_id']}");
        }

        return back()->with('error', "Pathao Dispatch Error: {$result['message']}");
    }

    public function trackPathao(Order $order, PathaoService $pathaoService)
    {
        if (! $order->consignment_id) {
            return back()->with('error', 'This order has no Pathao Consignment ID yet.');
        }

        $result = $pathaoService->trackOrder($order->consignment_id);

        if ($result['success']) {
            $newStatus = $result['status'] ?? $order->courier_status;
            $currentResponse = is_array($order->courier_response) ? $order->courier_response : [];
            $currentResponse['latest_track'] = $result['data'] ?? [];

            $order->update([
                'courier_status' => $newStatus,
                'courier_response' => $currentResponse,
            ]);

            return back()->with('success', "Pathao status updated: {$newStatus}");
        }

        return back()->with('error', "Failed to fetch status from Pathao: {$result['message']}");
    }

    public function getPathaoZones(Request $request, PathaoService $pathaoService)
    {
        $cityId = (int) $request->get('city_id');
        if (! $cityId) {
            return response()->json([]);
        }

        $zones = $pathaoService->getZones($cityId);

        return response()->json($zones);
    }

    public function getPathaoAreas(Request $request, PathaoService $pathaoService)
    {
        $zoneId = (int) $request->get('zone_id');
        if (! $zoneId) {
            return response()->json([]);
        }

        $areas = $pathaoService->getAreas($zoneId);

        return response()->json($areas);
    }

    public function invoice(Order $order)
    {
        $order->load(['items.product']);
        $invoiceDesign = PrintDesignService::getInvoiceDesign();

        return view('admin.orders.invoice', compact('order', 'invoiceDesign'));
    }

    public function bulkLabels(Request $request)
    {
        $rawIds = (string) $request->query('ids', '');
        $ids = collect(explode(',', $rawIds))
            ->map(fn (string $v): int => (int) trim($v))
            ->filter(fn (int $v): bool => $v > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return redirect()->route('admin.orders.index')
                ->with('error', 'Please select at least one order to print packing labels.');
        }

        $ordersById = Order::with('items')
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $orders = $ids->map(fn (int $id) => $ordersById->get($id))->filter()->values();

        if ($orders->isEmpty()) {
            return redirect()->route('admin.orders.index')
                ->with('error', 'No matching orders found for label printing.');
        }

        $layout = $request->query('layout', 'thermal') === 'a4' ? 'a4' : 'thermal';
        $storePhone = (string) Setting::get('phone', '+880 1721-551970');
        $storeAddress = (string) Setting::get('address', 'Dhaka, Bangladesh');
        $labelDesign = PrintDesignService::getLabelDesign();

        return view('admin.orders.bulk-labels', compact('orders', 'layout', 'storePhone', 'storeAddress', 'labelDesign'));
    }
}
