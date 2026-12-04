<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionItem extends Model
{
    protected $fillable = [
        'transaction_id', 'medicine_id', 'medicine_name', 'unit', 'unit_price', 'quantity', 'line_total',
    ];

    protected function casts(): array
    {
        return ['unit_price' => 'integer', 'quantity' => 'integer', 'line_total' => 'integer'];
    }

    public function transaction(): BelongsTo { return $this->belongsTo(Transaction::class); }
    public function medicine(): BelongsTo { return $this->belongsTo(Medicine::class); }
}
