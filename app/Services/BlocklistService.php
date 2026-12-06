<?php

namespace App\Services;

use App\Models\BlockedCustomer;
use Illuminate\Support\Facades\Auth;

class BlocklistService
{
    /**
     * Normalize Bangladeshi phone numbers into 11-digit 01XXXXXXXXX for consistent blocking.
     */
    public function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', trim($raw)) ?? '';

        if (str_starts_with($digits, '8801') && strlen($digits) === 13) {
            return substr($digits, 2);
        }
        if (str_starts_with($digits, '1') && strlen($digits) === 10) {
            return '0'.$digits;
        }

        return $digits;
    }

    /**
     * Normalize value based on block type (phone or ip).
     */
    public function normalizeValue(string $type, string $value): string
    {
        if ($type === 'phone') {
            return $this->normalizePhone($value);
        }

        return trim($value);
    }

    /**
     * Block a phone number or IP address.
     */
    public function block(string $type, string $value, ?string $reason = null): BlockedCustomer
    {
        $normalized = $this->normalizeValue($type, $value);

        return BlockedCustomer::updateOrCreate(
            ['type' => $type, 'value' => $normalized],
            [
                'reason' => $reason ? trim($reason) : null,
                'blocked_by' => Auth::id(),
            ]
        );
    }

    /**
     * Check if a given phone number or IP address is blocked, and record the blocked attempt.
     */
    public function checkAndRecordHit(?string $phone, ?string $ip): ?BlockedCustomer
    {
        $normalizedPhone = $phone ? $this->normalizePhone($phone) : '';
        $cleanIp = $ip ? trim($ip) : '';

        $entry = BlockedCustomer::query()
            ->where(function ($query) use ($normalizedPhone, $cleanIp): void {
                if ($normalizedPhone !== '') {
                    $query->orWhere(function ($q) use ($normalizedPhone): void {
                        $q->where('type', 'phone')->where('value', $normalizedPhone);
                    });
                }
                if ($cleanIp !== '') {
                    $query->orWhere(function ($q) use ($cleanIp): void {
                        $q->where('type', 'ip')->where('value', $cleanIp);
                    });
                }
            })
            ->first();

        if ($entry) {
            $entry->increment('hits_count');
            $entry->update(['last_blocked_at' => now()]);
        }

        return $entry;
    }
}
