<?php

namespace App\Models;

use App\Services\BarcodeService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'title',
        'slug',
        'sku',
        'barcode',
        'description',
        'short_description',
        'price',
        'compare_at_price',
        'stock',
        'primary_image',
        'fb_post_id',
        'fb_permalink',
        'is_featured',
        'is_sale',
        'is_new',
        'is_customizable',
        'is_active',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'focus_keyword',
    ];

    protected static function booted(): void
    {
        static::created(function (Product $product): void {
            if (empty(trim((string) $product->barcode))) {
                $candidate = BarcodeService::formatProductCode((int) $product->id);
                while (static::where('barcode', $candidate)->where('id', '!=', $product->id)->exists()) {
                    $candidate = '8801'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
                }
                $product->barcode = $candidate;
                $product->saveQuietly();
            }
        });
    }

    protected $casts = [
        'price' => 'decimal:2',
        'compare_at_price' => 'decimal:2',
        'stock' => 'integer',
        'is_featured' => 'boolean',
        'is_sale' => 'boolean',
        'is_new' => 'boolean',
        'is_customizable' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order', 'asc');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)->latest();
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)
            ->where('is_approved', true)
            ->latest();
    }

    public function getDiscountPercentAttribute(): int
    {
        if ($this->compare_at_price && $this->compare_at_price > $this->price) {
            return (int) round((($this->compare_at_price - $this->price) / $this->compare_at_price) * 100);
        }

        return 0;
    }

    public function getNameAttribute(): string
    {
        return $this->title ?? '';
    }

    public function getSupportsCustomizationAttribute(): bool
    {
        if ((bool) $this->is_customizable) {
            return true;
        }

        $catSlug = strtolower((string) ($this->category?->slug ?? ''));

        return str_contains($catSlug, 'hoodie');
    }

    public function getResolvedBarcodeAttribute(): string
    {
        $code = trim((string) $this->barcode);

        return $code !== '' ? $code : BarcodeService::formatProductCode((int) ($this->id ?? 0));
    }

    public function getBarcodeSvgAttribute(): string
    {
        return app(BarcodeService::class)->renderSvg($this->resolved_barcode, 30, 1.35, false);
    }

    public function getFormattedPriceAttribute(): string
    {
        return '৳ '.number_format($this->price, 0);
    }

    public function getFormattedComparePriceAttribute(): ?string
    {
        return $this->compare_at_price ? '৳ '.number_format($this->compare_at_price, 0) : null;
    }

    public function getPrimaryImageUrlAttribute(): string
    {
        if ($this->primary_image) {
            $img = trim($this->primary_image);

            if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://')) {
                return $img;
            }

            if (str_starts_with($img, 'assets/') || str_starts_with($img, 'images/')) {
                return asset($img);
            }

            if (str_starts_with($img, 'uploads/')) {
                return asset($img);
            }

            // Direct check in public/uploads/
            if (file_exists(public_path('uploads/'.$img))) {
                return asset('uploads/'.$img);
            }

            if (str_starts_with($img, 'storage/')) {
                return asset($img);
            }

            return asset('storage/'.ltrim($img, '/'));
        }

        return asset('assets/images/logo.png');
    }
}
