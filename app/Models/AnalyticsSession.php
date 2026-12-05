<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnalyticsSession extends Model
{
    protected $fillable = [
        'session_id',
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

    public function events(): HasMany
    {
        return $this->hasMany(AnalyticsEvent::class, 'session_id', 'session_id');
    }
}
