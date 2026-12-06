<?php

namespace App\Services;

use App\Models\Voucher;

class DiscountService
{
    public function calculate(?Voucher $voucher, int $subtotal): int
    {
        if (!$voucher) {
            return 0;
        }

        $discount = $voucher->type === 'percentage'
            ? (int) floor($subtotal * $voucher->value / 100)
            : min($voucher->value, $subtotal);

        if ($voucher->maximum_discount !== null) {
            $discount = min($discount, $voucher->maximum_discount);
        }

        return min($discount, $subtotal);
    }
}
