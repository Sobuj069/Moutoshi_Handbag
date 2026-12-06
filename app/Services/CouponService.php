<?php

namespace App\Services;

use App\Models\Coupon;

class CouponService
{
    /**
     * Validate a coupon code and calculate the exact discount amount.
     *
     * @return array{valid: bool, message: string, coupon: ?Coupon, discount: float, code: ?string}
     */
    public function evaluate(string $rawCode, float $subtotal, float $deliveryCharge): array
    {
        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            return [
                'valid' => false,
                'message' => 'Please enter a coupon code.',
                'coupon' => null,
                'discount' => 0.0,
                'code' => null,
            ];
        }

        $coupon = Coupon::whereRaw('UPPER(code) = ?', [$code])->first();
        if (! $coupon) {
            return [
                'valid' => false,
                'message' => "Coupon code \"{$code}\" is invalid.",
                'coupon' => null,
                'discount' => 0.0,
                'code' => null,
            ];
        }

        if (! $coupon->is_active) {
            return [
                'valid' => false,
                'message' => "Coupon \"{$coupon->code}\" is currently disabled.",
                'coupon' => null,
                'discount' => 0.0,
                'code' => null,
            ];
        }

        if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
            return [
                'valid' => false,
                'message' => "Coupon \"{$coupon->code}\" is not active yet.",
                'coupon' => null,
                'discount' => 0.0,
                'code' => null,
            ];
        }

        if ($coupon->isExpired()) {
            return [
                'valid' => false,
                'message' => "Coupon \"{$coupon->code}\" has expired.",
                'coupon' => null,
                'discount' => 0.0,
                'code' => null,
            ];
        }

        if ($coupon->isUsageExhausted()) {
            return [
                'valid' => false,
                'message' => "Coupon \"{$coupon->code}\" has reached its maximum usage limit.",
                'coupon' => null,
                'discount' => 0.0,
                'code' => null,
            ];
        }

        $minOrder = (float) $coupon->min_order_amount;
        if ($minOrder > 0 && $subtotal < $minOrder) {
            return [
                'valid' => false,
                'message' => 'Minimum order of ৳'.number_format($minOrder, 0)." is required for \"{$coupon->code}\".",
                'coupon' => null,
                'discount' => 0.0,
                'code' => null,
            ];
        }

        $discount = match ($coupon->type) {
            'percent' => round(($subtotal * (float) $coupon->value) / 100, 0),
            'free_delivery' => max(0.0, $deliveryCharge),
            default => (float) $coupon->value,
        };

        if ($coupon->type === 'percent' && $coupon->max_discount !== null && (float) $coupon->max_discount > 0) {
            $discount = min($discount, (float) $coupon->max_discount);
        }

        // Never discount more than the full payable order total
        $maxAllowed = max(0.0, $subtotal + $deliveryCharge);
        $discount = round(min($discount, $maxAllowed), 2);

        return [
            'valid' => true,
            'message' => "Coupon \"{$coupon->code}\" applied! You saved ৳".number_format($discount, 0).'.',
            'coupon' => $coupon,
            'discount' => $discount,
            'code' => $coupon->code,
        ];
    }
}
