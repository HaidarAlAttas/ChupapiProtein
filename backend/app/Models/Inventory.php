<?php

/**
 * Inventory model – the stock level of one product (UC-11 Manage Inventory Levels).
 *
 * Attributes (see class diagram):
 *   id : int, product_id : int, quantity : int, low_stock_threshold : int,
 *   created_at : datetime, updated_at : datetime
 *
 * Methods from the class diagram: restock(), decrementStock(), isLowStock().
 * "is_low_stock" is added to every JSON response so the page can show the
 * red LOW STOCK label without working it out again.
 *
 * Author: Rayyan Bin Abdul Rahman
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class Inventory extends Model
{
    /** Columns that may be filled from a request. */
    protected $fillable = ['product_id', 'quantity', 'low_stock_threshold'];

    /** Data types used when reading the attributes. */
    protected $casts = [
        'id'                  => 'integer',
        'product_id'          => 'integer',
        'quantity'            => 'integer',
        'low_stock_threshold' => 'integer',
        'created_at'          => 'datetime',
        'updated_at'          => 'datetime',
    ];

    /** Extra value sent to React in every response. */
    protected $appends = ['is_low_stock'];

    // ------------------------------------------------------------ relationship

    /** The product this stock record belongs to. */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    // ------------------------------------------------------------ getters

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProductId(): int
    {
        return $this->product_id;
    }

    public function getQuantity(): int
    {
        return (int) $this->quantity;
    }

    public function getLowStockThreshold(): int
    {
        return (int) $this->low_stock_threshold;
    }

    // ------------------------------------------------------------ setters

    public function setProductId(int $productId): void
    {
        $this->product_id = $productId;
    }

    /** Set the stock quantity; a negative number is not allowed. */
    public function setQuantity(int $quantity): void
    {
        if ($quantity < 0) {
            throw new InvalidArgumentException('Quantity cannot be negative.');
        }
        $this->quantity = $quantity;
    }

    /** Set the level at which the product counts as "low stock"; cannot be negative. */
    public function setLowStockThreshold(int $threshold): void
    {
        if ($threshold < 0) {
            throw new InvalidArgumentException('Low stock threshold cannot be negative.');
        }
        $this->low_stock_threshold = $threshold;
    }

    // ------------------------------------------------------------ class-diagram methods

    /** Add stock when a delivery arrives, then save. */
    public function restock(int $amount): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Restock amount must be more than 0.');
        }
        $this->quantity = $this->getQuantity() + $amount;
        $this->save();
    }

    /** Remove stock (used later by checkout); the quantity never goes below 0. */
    public function decrementStock(int $amount): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount to remove must be more than 0.');
        }
        $this->quantity = max(0, $this->getQuantity() - $amount);
        $this->save();
    }

    /** True when the quantity is at or below the low stock threshold. */
    public function isLowStock(): bool
    {
        return $this->getQuantity() <= $this->getLowStockThreshold();
    }

    /** Makes "is_low_stock" appear in the JSON (see $appends). */
    public function getIsLowStockAttribute(): bool
    {
        return $this->isLowStock();
    }

    // ------------------------------------------------------------ search

    /**
     * Search criteria: the keyword matches part of the product name or brand
     * (not case-sensitive), or the exact inventory ID when the keyword is a number.
     */
    public function scopeMatching($query, string $keyword)
    {
        $like = '%' . mb_strtolower($keyword) . '%';

        return $query->where(function ($inner) use ($keyword, $like) {
            $inner->whereHas('product', function ($product) use ($like) {
                $product->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(brand) LIKE ?', [$like]);
            });

            if (ctype_digit($keyword)) {
                $inner->orWhere('id', (int) $keyword);
            }
        });
    }

    /** Search criteria: only records whose quantity is at or below their threshold. */
    public function scopeLowStock($query)
    {
        return $query->whereColumn('quantity', '<=', 'low_stock_threshold');
    }
}
