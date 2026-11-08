<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

<<<<<<< HEAD
    // Relationship: Belongs To Category
=======
>>>>>>> origin/main
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
<<<<<<< HEAD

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
=======
>>>>>>> origin/main
}