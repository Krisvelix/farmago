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
            'voucher_code' => ['required', 'string', 'max:50'],
            'use_voucher' => ['nullable', 'boolean'],
        ]);
        $cart = session('cart', []);

        if (empty($cart)) {
            return redirect()->route('customer.cart')->with('error', 'Keranjang masih kosong.');
        }

        [$voucher, $subtotal] = $this->findUsableVoucher($validated['voucher_code'], $cart);
        $discount = $this->calculateDiscount($voucher, $subtotal);

        session()->put('checkout_voucher', [
            'code' => $voucher->code,
            'discount' => $discount,
            'use' => $request->boolean('use_voucher'),
        ]);

        return redirect()->route('customer.cart')->with(
            'success',
            $request->boolean('use_voucher')
                ? 'Voucher valid dan diskon sudah diterapkan.'
                : 'Voucher valid dan disimpan. Voucher belum digunakan.'
        );
    }

    public function removeVoucher()
    {
        session()->forget('checkout_voucher');

        return redirect()->route('customer.cart')->with('success', 'Voucher tidak digunakan.');
    }

    public function create()
    {
        $cart = session('cart', []);

        if (empty($cart)) {
            return redirect()->route('customer.cart')->with('error', 'Keranjang masih kosong.');
        }

        $subtotal = collect($cart)->sum(fn ($item) => (int) ($item['unit_price'] ?? 0) * (int) ($item['quantity'] ?? 0));
        $appliedVoucher = session('checkout_voucher');
        $discount = $appliedVoucher['use'] ?? false ? (int) ($appliedVoucher['discount'] ?? 0) : 0;
        $grandTotal = max(0, $subtotal - $discount);

        return view('customer.checkout.index', compact('cart', 'subtotal', 'appliedVoucher', 'discount', 'grandTotal'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'string', 'max:30'],
            'shipping_address' => ['required', 'string', 'max:2000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'use_voucher' => ['nullable', 'boolean'],
        ]);

        $cart = session('cart', []);

        if (empty($cart)) {
            return redirect()->route('customer.cart')->with('error', 'Keranjang masih kosong.');
        }

        try {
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

                    $medicine = Medicine::with('pharmacy')->lockForUpdate()->find($medicineId);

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

                $groups = collect($lockedItems)->groupBy(fn ($item) => $item['medicine']->pharmacy_id);
                $subtotal = collect($lockedItems)->sum(fn ($item) => $item['medicine']->price * $item['quantity']);
                $voucher = null;
                $discountTotal = 0;

                $voucherCode = (bool) ($validated['use_voucher'] ?? false)
                    ? ($validated['voucher_code'] ?? session('checkout_voucher.code'))
                    : null;

                if (filled($voucherCode)) {
                    $code = strtoupper(trim($voucherCode));
                    $voucher = Voucher::where('code', $code)->lockForUpdate()->first();

                    if (
                        !$voucher ||
                        !$voucher->is_active ||
                        now()->lt($voucher->starts_at) ||
                        now()->gt($voucher->expires_at) ||
                        $voucher->used_quota >= $voucher->quota ||
                        !$voucher->pharmacy ||
                        $voucher->pharmacy->verification_status !== 'approved'
                    ) {
                        throw ValidationException::withMessages([
                            'voucher_code' => 'Voucher tidak tersedia, sudah kedaluwarsa, atau kuotanya habis.',
                        ]);
                    }

                    if ($groups->count() !== 1 || !$groups->has($voucher->pharmacy_id)) {
                        throw ValidationException::withMessages([
                            'voucher_code' => 'Voucher hanya dapat digunakan jika semua item berasal dari apotek penerbit voucher.',
                        ]);
                    }

                    $voucherSubtotal = $groups->get($voucher->pharmacy_id)->sum(
                        fn ($item) => $item['medicine']->price * $item['quantity']
                    );

                    if ($voucherSubtotal < $voucher->minimum_purchase) {
                        throw ValidationException::withMessages([
                            'voucher_code' => 'Total belanja belum mencapai minimum penggunaan voucher.',
                        ]);
                    }

                    $discountTotal = $voucher->type === 'percentage'
                        ? (int) floor($voucherSubtotal * $voucher->value / 100)
                        : min($voucher->value, $voucherSubtotal);

                    if ($voucher->maximum_discount !== null) {
                        $discountTotal = min($discountTotal, $voucher->maximum_discount);
                    }

                    $voucher->increment('used_quota');
                }

                $checkout = Checkout::create([
                    'checkout_code' => $this->uniqueCode('CHK'),
                    'customer_id' => auth()->id(),
                    'voucher_id' => $voucher?->id,
                    'voucher_code_snapshot' => $voucher?->code,
                    'subtotal' => $subtotal,
                    'discount_total' => $discountTotal,
                    'grand_total' => $subtotal - $discountTotal,
                    'recipient_name' => $validated['recipient_name'],
                    'recipient_phone' => $validated['recipient_phone'],
                    'shipping_address' => $validated['shipping_address'],
                    'note' => $validated['note'] ?? null,
                ]);

                foreach ($groups as $pharmacyId => $items) {
                    $groupSubtotal = $items->sum(fn ($item) => $item['medicine']->price * $item['quantity']);
                    $groupDiscount = $voucher && (int) $pharmacyId === (int) $voucher->pharmacy_id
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
                            $medicine->update(['is_available' => false]);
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
        } catch (ValidationException $exception) {
            throw $exception;
        }

        session()->forget('cart');

        return redirect()->route('customer.cart')
            ->with('success', "Checkout berhasil dibuat dengan kode {$checkout->checkout_code}. Pembayaran dilakukan secara COD.");
    }

    private function findUsableVoucher(string $code, array $cart): array
    {
        $voucher = Voucher::where('code', strtoupper(trim($code)))->first();

        if (
            !$voucher ||
            !$voucher->is_active ||
            now()->lt($voucher->starts_at) ||
            now()->gt($voucher->expires_at) ||
            $voucher->used_quota >= $voucher->quota ||
            !$voucher->pharmacy ||
            $voucher->pharmacy->verification_status !== 'approved'
        ) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Voucher tidak valid, tidak aktif, kedaluwarsa, atau kuotanya habis.',
            ]);
        }

        $items = collect($cart)->filter(fn ($item) => (int) ($item['quantity'] ?? 0) > 0);
        $lockedItems = $items->map(function ($item, $key) {
            $medicineId = (int) ($item['medicine_id'] ?? $key);
            $quantity = (int) ($item['quantity'] ?? 0);
            $medicine = Medicine::with('pharmacy')->find($medicineId);

            if (
                !$medicine ||
                !$medicine->is_available ||
                $medicine->stock < $quantity ||
                !$medicine->pharmacy ||
                $medicine->pharmacy->verification_status !== 'approved'
            ) {
                throw ValidationException::withMessages([
                    'voucher_code' => 'Stok atau ketersediaan obat berubah. Periksa kembali keranjang Anda.',
                ]);
            }

            return compact('medicine', 'quantity');
        });
        $pharmacyIds = $lockedItems->map(fn ($item) => (int) $item['medicine']->pharmacy_id)->unique();

        if ($pharmacyIds->count() !== 1 || !$pharmacyIds->contains((int) $voucher->pharmacy_id)) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Voucher hanya dapat digunakan jika semua item berasal dari apotek penerbit voucher.',
            ]);
        }

        $subtotal = $lockedItems->sum(fn ($item) => $item['medicine']->price * $item['quantity']);

        if ($subtotal < $voucher->minimum_purchase) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Total belanja belum mencapai minimum penggunaan voucher.',
            ]);
        }

        return [$voucher, $subtotal];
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
            ($prefix === 'CHK' && Checkout::where('checkout_code', $code)->exists()) ||
            ($prefix === 'ORD' && Transaction::where('order_code', $code)->exists())
        );

        return $code;
    }
}
