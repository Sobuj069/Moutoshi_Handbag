<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_name',
        'variant_name',
        'custom_text',
        'customization_json',
        'price',
        'quantity',
        'total',
        'image_url',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'total' => 'decimal:2',
        'quantity' => 'integer',
        'customization_json' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getResolvedImageUrlAttribute(): string
    {
        $raw = trim((string) $this->image_url);

        // If stored URL points to a dev host or stale external seed host and product exists locally, use live product image
        if ($raw === '' || str_contains($raw, 'localhost') || str_contains($raw, '127.0.0.1') || str_contains($raw, 'thepatchee.com')) {
            if ($this->product && $this->product->primary_image) {
                return $this->product->primary_image_url;
            }
            if ($raw !== '' && (str_contains($raw, 'localhost') || str_contains($raw, '127.0.0.1'))) {
                $path = ltrim((string) parse_url($raw, PHP_URL_PATH), '/');
                if ($path !== '') {
                    return asset($path);
                }
            }
        }

        if ($raw !== '') {
            if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
                return $raw;
            }
            if (str_starts_with($raw, 'assets/') || str_starts_with($raw, 'images/') || str_starts_with($raw, 'uploads/')) {
                return asset($raw);
            }
            if (file_exists(public_path('uploads/'.$raw))) {
                return asset('uploads/'.$raw);
            }
            if (str_starts_with($raw, 'storage/')) {
                return asset($raw);
            }

            return asset('storage/'.ltrim($raw, '/'));
        }

        return asset('assets/images/logo.png');
    }
}
