<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Checkout;
use App\Models\Medicine;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function applyVoucher(Request $request)
    {
        $validated = $request->validate([
            'voucher_id' => ['required', 'integer', 'exists:vouchers,id'],
        ]);

        $cart = session('cart', []);

        if (empty($cart)) {
            return redirect()->route('customer.cart')
                ->with('error', 'Keranjang masih kosong.');
        }

        $claimedVoucherIds = array_map(
            'intval',
            session('claimed_vouchers', [])
        );

        $voucher = Voucher::with('pharmacy')
            ->findOrFail($validated['voucher_id']);

        if (!in_array((int) $voucher->id, $claimedVoucherIds, true)) {
            return back()->with('error', 'Kamu belum mengklaim voucher ini.');
        }

        if (
            !$voucher->is_active ||
            now()->lt($voucher->starts_at) ||
            now()->gt($voucher->expires_at) ||
            $voucher->used_quota >= $voucher->quota ||
            !$voucher->pharmacy ||
            $voucher->pharmacy->verification_status !== 'approved'
        ) {
            return back()->with('error', 'Voucher sudah tidak tersedia.');
        }

        $cartPharmacyIds = collect($cart)
            ->map(fn ($item) => (int) ($item['pharmacy_id'] ?? 0))
            ->unique();

        if (
            $cartPharmacyIds->count() !== 1 ||
            !$cartPharmacyIds->contains((int) $voucher->pharmacy_id)
        ) {
            return back()->with(
                'error',
                'Voucher hanya dapat digunakan jika semua obat berasal dari apotek penerbit voucher.'
            );
        }

        $pharmacySubtotal = collect($cart)
            ->filter(
                fn ($item) =>
                    (int) ($item['pharmacy_id'] ?? 0) === (int) $voucher->pharmacy_id
            )
            ->sum(
                fn ($item) =>
                    (int) $item['unit_price'] * (int) $item['quantity']
            );

        if ($pharmacySubtotal < $voucher->minimum_purchase) {
            $minimum = number_format(
                $voucher->minimum_purchase,
                0,
                ',',
                '.'
            );

            return back()->with(
                'error',
                "Minimum belanja untuk voucher ini adalah Rp{$minimum}."
            );
        }

        session()->put('checkout_voucher', [
            'voucher_id' => $voucher->id,
        ]);

        return redirect()->route('customer.cart')
            ->with('success', 'Voucher berhasil dipilih dan siap digunakan.');
    }

    public function removeVoucher()
    {
        session()->forget('checkout_voucher');

        return redirect()->route('customer.cart')
            ->with('success', 'Voucher tidak digunakan.');
    }

    public function create()
    {
        $cart = session('cart', []);

        if (empty($cart)) {
            return redirect()->route('customer.cart')
                ->with('error', 'Keranjang masih kosong.');
        }

        $subtotal = collect($cart)->sum(
            fn ($item) =>
                (int) ($item['unit_price'] ?? 0) *
                (int) ($item['quantity'] ?? 0)
        );

        $appliedVoucher = null;
        $discount = 0;

        $voucherId = session('checkout_voucher.voucher_id');

        if ($voucherId) {
            $claimedVoucherIds = array_map(
                'intval',
                session('claimed_vouchers', [])
            );

            $voucher = Voucher::with('pharmacy')->find($voucherId);

            if (
                !$voucher ||
                !in_array((int) $voucherId, $claimedVoucherIds, true) ||
                !$voucher->is_active ||
                now()->lt($voucher->starts_at) ||
                now()->gt($voucher->expires_at) ||
                $voucher->used_quota >= $voucher->quota ||
                !$voucher->pharmacy ||
                $voucher->pharmacy->verification_status !== 'approved'
            ) {
                session()->forget('checkout_voucher');

                return redirect()->route('customer.cart')
                    ->with(
                        'error',
                        'Voucher sudah tidak tersedia. Silakan pilih voucher lain.'
                    );
            }

            $pharmacyIds = collect($cart)
                ->pluck('pharmacy_id')
                ->map(fn ($id) => (int) $id)
                ->unique();

            if (
                $pharmacyIds->count() !== 1 ||
                !$pharmacyIds->contains((int) $voucher->pharmacy_id)
            ) {
                return redirect()->route('customer.cart')
                    ->with(
                        'error',
                        'Voucher hanya berlaku untuk belanja dari satu apotek penerbit.'
                    );
            }

            $voucherSubtotal = collect($cart)
                ->filter(
                    fn ($item) =>
                        (int) $item['pharmacy_id'] === (int) $voucher->pharmacy_id
                )
                ->sum(
                    fn ($item) =>
                        (int) $item['unit_price'] * (int) $item['quantity']
                );

            if ($voucherSubtotal < $voucher->minimum_purchase) {
                return redirect()->route('customer.cart')
                    ->with(
                        'error',
                        'Subtotal belum memenuhi minimum belanja voucher.'
                    );
            }

            $discount = $this->calculateDiscount(
                $voucher,
                (int) $voucherSubtotal
            );

            $appliedVoucher = [
                'voucher_id' => $voucher->id,
                'code' => $voucher->code,
                'use' => true,
            ];
        }

        $grandTotal = max(0, $subtotal - $discount);

        return view('customer.checkout.index', compact(
            'cart',
            'subtotal',
            'appliedVoucher',
            'discount',
            'grandTotal'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'string', 'max:30'],
            'shipping_address' => ['required', 'string', 'max:2000'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $cart = session('cart', []);

        if (empty($cart)) {
            return redirect()->route('customer.cart')
                ->with('error', 'Keranjang masih kosong.');
        }

        $checkout = DB::transaction(function () use ($validated, $cart) {
            $lockedItems = [];

            foreach ($cart as $key => $cartItem) {
                $medicineId = (int) ($cartItem['medicine_id'] ?? $key);
                $quantity = (int) ($cartItem['quantity'] ?? 0);

                if ($medicineId < 1 || $quantity < 1) {
                    throw ValidationException::withMessages([
                        'cart' => 'Isi keranjang tidak valid. Silakan periksa kembali keranjang Anda.',
                    ]);
                }

                $medicine = Medicine::with('pharmacy')
                    ->lockForUpdate()
                    ->find($medicineId);

                if (
                    !$medicine ||
                    !$medicine->is_available ||
                    $medicine->stock < $quantity ||
                    !$medicine->pharmacy ||
                    $medicine->pharmacy->verification_status !== 'approved'
                ) {
                    $medicineName = $medicine?->name ?? 'tidak ditemukan';

                    throw ValidationException::withMessages([
                        'cart' => "Stok atau ketersediaan obat '{$medicineName}' berubah. Keranjang tidak dihapus.",
                    ]);
                }

                $lockedItems[] = compact('medicine', 'quantity');
            }

            $groups = collect($lockedItems)->groupBy(
                fn ($item) => $item['medicine']->pharmacy_id
            );

            $subtotal = collect($lockedItems)->sum(
                fn ($item) =>
                    $item['medicine']->price * $item['quantity']
            );

            $voucher = null;
            $discountTotal = 0;

            $voucherId = session('checkout_voucher.voucher_id');

            $claimedVoucherIds = array_map(
                'intval',
                session('claimed_vouchers', [])
            );

            if ($voucherId) {
                $voucher = Voucher::with('pharmacy')
                    ->lockForUpdate()
                    ->find($voucherId);

                if (
                    !$voucher ||
                    !in_array((int) $voucherId, $claimedVoucherIds, true) ||
                    !$voucher->is_active ||
                    now()->lt($voucher->starts_at) ||
                    now()->gt($voucher->expires_at) ||
                    $voucher->used_quota >= $voucher->quota ||
                    !$voucher->pharmacy ||
                    $voucher->pharmacy->verification_status !== 'approved'
                ) {
                    throw ValidationException::withMessages([
                        'voucher' => 'Voucher tidak tersedia, kedaluwarsa, atau kuotanya habis.',
                    ]);
                }

                if (
                    $groups->count() !== 1 ||
                    !$groups->has($voucher->pharmacy_id)
                ) {
                    throw ValidationException::withMessages([
                        'voucher' => 'Voucher hanya dapat digunakan jika semua item berasal dari apotek penerbit voucher.',
                    ]);
                }

                $voucherSubtotal = $groups->get($voucher->pharmacy_id)->sum(
                    fn ($item) =>
                        $item['medicine']->price * $item['quantity']
                );

                if ($voucherSubtotal < $voucher->minimum_purchase) {
                    throw ValidationException::withMessages([
                        'voucher' => 'Total belanja belum mencapai minimum penggunaan voucher.',
                    ]);
                }

                $discountTotal = $this->calculateDiscount(
                    $voucher,
                    (int) $voucherSubtotal
                );

                $voucher->increment('used_quota');
            }

            $checkout = Checkout::create([
                'checkout_code' => $this->uniqueCode('CHK'),
                'customer_id' => auth()->id(),
                'voucher_id' => $voucher?->id,
                'voucher_code_snapshot' => $voucher?->code,
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'grand_total' => max(0, $subtotal - $discountTotal),
                'recipient_name' => $validated['recipient_name'],
                'recipient_phone' => $validated['recipient_phone'],
                'shipping_address' => $validated['shipping_address'],
                'note' => $validated['note'] ?? null,
            ]);

            foreach ($groups as $pharmacyId => $items) {
                $groupSubtotal = $items->sum(
                    fn ($item) =>
                        $item['medicine']->price * $item['quantity']
                );

                $groupDiscount = $voucher &&
                    (int) $pharmacyId === (int) $voucher->pharmacy_id
                    ? $discountTotal
                    : 0;

                $transaction = Transaction::create([
                    'checkout_id' => $checkout->id,
                    'customer_id' => auth()->id(),
                    'pharmacy_id' => $pharmacyId,
                    'order_code' => $this->uniqueCode('ORD'),
                    'subtotal' => $groupSubtotal,
                    'discount_amount' => $groupDiscount,
                    'total' => $groupSubtotal - $groupDiscount,
                    'order_status' => 'menunggu_konfirmasi',
                    'payment_status' => 'belum_dibayar',
                ]);

                foreach ($items as $item) {
                    $medicine = $item['medicine'];
                    $quantity = $item['quantity'];

                    $transaction->items()->create([
                        'medicine_id' => $medicine->id,
                        'medicine_name' => $medicine->name,
                        'unit' => $medicine->unit,
                        'unit_price' => $medicine->price,
                        'quantity' => $quantity,
                        'line_total' => $medicine->price * $quantity,
                    ]);

                    $medicine->decrement('stock', $quantity);

                    if ($medicine->stock <= 0) {
                        $medicine->update([
                            'is_available' => false,
                        ]);
                    }
                }

                Payment::create([
                    'transaction_id' => $transaction->id,
                    'method' => 'cod',
                    'status' => 'belum_dibayar',
                ]);
            }

            return $checkout;
        });

        session()->forget([
            'cart',
            'checkout_voucher',
        ]);

        return redirect()->route('customer.cart')
            ->with(
                'success',
                "Checkout berhasil dibuat dengan kode {$checkout->checkout_code}. Pembayaran dilakukan secara COD."
            );
    }

    private function calculateDiscount(Voucher $voucher, int $subtotal): int
    {
        $discount = $voucher->type === 'percentage'
            ? (int) floor($subtotal * $voucher->value / 100)
            : min($voucher->value, $subtotal);

        return $voucher->maximum_discount === null
            ? $discount
            : min($discount, $voucher->maximum_discount);
    }

    private function uniqueCode(string $prefix): string
    {
        do {
            $code = $prefix . '-' . strtoupper(Str::random(10));
        } while (
            ($prefix === 'CHK' &&
                Checkout::where('checkout_code', $code)->exists()) ||
            ($prefix === 'ORD' &&
                Transaction::where('order_code', $code)->exists())
        );

        return $code;
    }
}
