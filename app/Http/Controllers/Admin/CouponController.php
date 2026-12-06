<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(): View
    {
        $coupons = Coupon::latest()->paginate(20);

        return view('admin.coupons.index', compact('coupons'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('code', '')) ?? ''),
        ]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:coupons,code'],
            'type' => ['required', 'in:fixed,percent,free_delivery'],
            'value' => ['nullable', 'numeric', 'min:0'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
        ]);

        if ($validated['type'] !== 'free_delivery' && (float) ($validated['value'] ?? 0) <= 0) {
            return back()->withInput()->with('error', 'Discount value must be greater than 0.');
        }

        Coupon::create([
            'code' => $validated['code'],
            'type' => $validated['type'],
            'value' => $validated['type'] === 'free_delivery' ? 0 : (float) ($validated['value'] ?? 0),
            'min_order_amount' => (float) ($validated['min_order_amount'] ?? 0),
            'max_discount' => ! empty($validated['max_discount']) ? (float) $validated['max_discount'] : null,
            'usage_limit' => ! empty($validated['usage_limit']) ? (int) $validated['usage_limit'] : null,
            'expires_at' => ! empty($validated['expires_at']) ? $validated['expires_at'] : null,
            'is_active' => true,
        ]);

        return back()->with('success', "Coupon code \"{$validated['code']}\" created successfully!");
    }

    public function toggle(Coupon $coupon): RedirectResponse
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back()->with('success', "Coupon \"{$coupon->code}\" is now ".($coupon->is_active ? 'ACTIVE' : 'DISABLED').'.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $code = $coupon->code;
        $coupon->delete();

        return back()->with('success', "Coupon \"{$code}\" deleted.");
    }
}
