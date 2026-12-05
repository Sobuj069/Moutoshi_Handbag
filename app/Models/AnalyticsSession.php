<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnalyticsSession extends Model
{
    protected $fillable = [
        'session_id',
        'user_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'delivery_address',
        'landing_path',
        'referrer_url',
        'traffic_source',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'device_type',
        'ip_address',
        'user_agent',
        'cart_items_json',
        'cart_subtotal',
        'highest_stage',
        'reached_checkout_at',
        'purchased_at',
        'last_order_number',
        'last_page_url',
        'last_activity_at',
    ];

    protected $casts = [
        'cart_items_json' => 'array',
        'cart_subtotal' => 'decimal:2',
        'reached_checkout_at' => 'datetime',
        'purchased_at' => 'datetime',
        'last_activity_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(AnalyticsEvent::class, 'session_id', 'session_id');
    }

    /**
     * Format Bangladeshi phone number for wa.me WhatsApp recovery links.
     */
    public function getWhatsappPhoneAttribute(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->customer_phone);
        if (! $digits) {
            return null;
        }
        if (str_starts_with($digits, '01') && strlen($digits) === 11) {
            return '88'.$digits;
        }
        if (str_starts_with($digits, '8801') && strlen($digits) === 13) {
            return $digits;
        }

        return $digits;
    }
}
