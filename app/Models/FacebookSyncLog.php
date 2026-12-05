<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacebookSyncLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'fb_post_id',
        'status',
        'product_id',
        'fb_permalink',
        'caption_excerpt',
        'reason',
        'posted_at',
    ];

    protected $casts = [
        'posted_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
