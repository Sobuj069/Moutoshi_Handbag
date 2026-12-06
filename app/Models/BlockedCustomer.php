<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedCustomer extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'value',
        'reason',
        'blocked_by',
        'hits_count',
        'last_blocked_at',
    ];

    protected $casts = [
        'hits_count' => 'integer',
        'last_blocked_at' => 'datetime',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }
}
