<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Transaction extends Model
{
    protected $fillable = [
        'checkout_id', 'customer_id', 'pharmacy_id', 'order_code', 'subtotal',
        'discount_amount', 'total', 'order_status', 'payment_status', 'paid_at',
        'cancelled_at', 'cancelled_by', 'cancellation_reason', 'stock_restored_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer', 'discount_amount' => 'integer', 'total' => 'integer',
            'paid_at' => 'datetime', 'cancelled_at' => 'datetime', 'stock_restored_at' => 'datetime',
        ];
    }

    public function checkout(): BelongsTo { return $this->belongsTo(Checkout::class); }
    public function customer(): BelongsTo { return $this->belongsTo(User::class, 'customer_id'); }
    public function pharmacy(): BelongsTo { return $this->belongsTo(Pharmacy::class); }
    public function items(): HasMany { return $this->hasMany(TransactionItem::class); }
    public function payment(): HasOne { return $this->hasOne(Payment::class); }
}
