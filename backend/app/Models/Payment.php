<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Payment record for an order. The current coursework flow uses demo payment only. */
class Payment extends Model
{
    protected $fillable = ['order_id', 'amount', 'payment_method', 'status', 'transaction_reference', 'paid_at'];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
