<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'brand',
        'price',
        'description',
        'image_url',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    // Relationship: Belongs To Category
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function inventory(): HasOne
    {
        return $this->hasOne(Inventory::class);
    }

    // Getters & Setters
    public function getNameAttribute($value): string
    {
        return ucwords($value);
    }

    public function setNameAttribute($value): void
    {
        $this->attributes['name'] = trim($value);
    }

    public function getBrandAttribute($value): string
    {
        return ucwords($value);
    }

    public function setBrandAttribute($value): void
    {
        $this->attributes['brand'] = trim($value);
    }

    public function getPriceAttribute($value): float
    {
        return (float) $value;
    }

    public function setPriceAttribute($value): void
    {
        $this->attributes['price'] = (float) $value;
    }

    /** Resolve a stored local image path against the Laravel backend URL. */
    public function getImageUrlAttribute($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        // Keep externally hosted product images unchanged.
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }

        // Local images live in backend/public and must be served by Laravel,
        // not by the separate Vite development server.
        return url('/' . ltrim($value, '/'));
    }
}