<?php

namespace App\Models;

use App\Support\Thumbnail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id', 'category_id', 'name', 'slug', 'sku', 'short_description', 'description',
        'price', 'sale_price', 'stock', 'image', 'gallery', 'is_active', 'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'gallery' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    /** Products visible on the storefront: active, with an active vendor and category. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereHas('vendor', fn ($q) => $q->where('is_active', true))
            ->whereHas('category', fn ($q) => $q->where('is_active', true));
    }

    /** True when the main image is a square demo illustration (SVG) rather than a photo. */
    public function hasIllustration(): bool
    {
        return $this->image !== null && str_ends_with(strtolower($this->image), '.svg');
    }

    public function imageUrl(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    /** Small version of the main image for cards and lists (falls back to the full image). */
    public function thumbUrl(): ?string
    {
        return Thumbnail::url($this->image);
    }

    public function galleryUrls(): array
    {
        return collect($this->gallery ?? [])->map(fn ($p) => Storage::disk('public')->url($p))->all();
    }

    /** Main image and gallery as [full URL, thumbnail URL] pairs. */
    public function images(): array
    {
        return collect([$this->image, ...($this->gallery ?? [])])->filter()
            ->map(fn ($p) => ['full' => Storage::disk('public')->url($p), 'thumb' => Thumbnail::url($p)])
            ->values()->all();
    }

    public function hasDiscount(): bool
    {
        return $this->sale_price !== null && $this->price !== null && (float) $this->sale_price < (float) $this->price;
    }

    public function discountPercent(): ?int
    {
        return $this->hasDiscount() ? (int) round((1 - (float) $this->sale_price / (float) $this->price) * 100) : null;
    }

    public function displayPrice(): ?string
    {
        return $this->hasDiscount() ? $this->sale_price : $this->price;
    }
}
