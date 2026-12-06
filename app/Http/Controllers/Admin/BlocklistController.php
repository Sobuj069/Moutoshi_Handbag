<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedCustomer;
use App\Models\Order;
use App\Services\BlocklistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlocklistController extends Controller
{
    public function __construct(protected BlocklistService $blocklistService) {}

    public function index(Request $request): View
    {
        $query = BlockedCustomer::with('admin')->latest();

        if ($request->filled('type') && in_array($request->type, ['phone', 'ip'], true)) {
            $query->where('type', $request->type);
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function ($b) use ($q): void {
                $b->where('value', 'like', "%{$q}%")
                    ->orWhere('reason', 'like', "%{$q}%");
            });
        }

        $entries = $query->paginate(25)->withQueryString();
        $stats = [
            'phones' => BlockedCustomer::where('type', 'phone')->count(),
            'ips' => BlockedCustomer::where('type', 'ip')->count(),
            'total_hits' => (int) BlockedCustomer::sum('hits_count'),
        ];

        return view('admin.blocklist.index', compact('entries', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:phone,ip'],
            'value' => ['required', 'string', 'max:64'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $normalized = $this->blocklistService->normalizeValue($validated['type'], $validated['value']);
        if ($normalized === '') {
            return back()->with('error', 'Please enter a valid phone number or IP address.');
        }

        $this->blocklistService->block($validated['type'], $normalized, $validated['reason'] ?? null);

        return back()->with('success', strtoupper($validated['type'])." ({$normalized}) added to Blocklist.");
    }

    public function blockFromOrder(Request $request, Order $order): RedirectResponse
    {
        $reason = trim((string) $request->input('reason', "Fake/returned order #{$order->order_number}"));
        $blockedParts = [];

        if (! empty($order->customer_phone)) {
            $phoneEntry = $this->blocklistService->block('phone', (string) $order->customer_phone, $reason);
            $blockedParts[] = "Phone {$phoneEntry->value}";
        }

        if ($request->boolean('include_ip', true) && ! empty($order->customer_ip)) {
            $ipEntry = $this->blocklistService->block('ip', (string) $order->customer_ip, $reason);
            $blockedParts[] = "IP {$ipEntry->value}";
        }

        if ($blockedParts === []) {
            return back()->with('error', 'No phone number or IP found on this order.');
        }

        return back()->with('success', 'Blocked: '.implode(' & ', $blockedParts).'. Future orders will be rejected automatically.');
    }

    public function destroy(BlockedCustomer $blockedCustomer): RedirectResponse
    {
        $val = $blockedCustomer->value;
        $blockedCustomer->delete();

        return back()->with('success', "Removed \"{$val}\" from Blocklist.");
    }
}
