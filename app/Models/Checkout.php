<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Checkout extends Model
{
    protected $fillable = [
        'checkout_code', 'customer_id', 'voucher_id', 'voucher_code_snapshot',
        'subtotal', 'discount_total', 'grand_total', 'recipient_name',
        'recipient_phone', 'shipping_address', 'note',
    ];

    protected function casts(): array
    {
        return ['subtotal' => 'integer', 'discount_total' => 'integer', 'grand_total' => 'integer'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(User::class, 'customer_id'); }
    public function voucher(): BelongsTo { return $this->belongsTo(Voucher::class); }
    public function transactions(): HasMany { return $this->hasMany(Transaction::class); }
}
