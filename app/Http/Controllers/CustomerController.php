<?php

namespace App\Http\Controllers;

use App\Models\ConfirmationRequest;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\Transaction;
use Illuminate\Http\Request;
use App\Models\Voucher;
use App\Services\DiscountService;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function __construct(private DiscountService $discounts)
    {
    }

    public function claimVoucher(Voucher $voucher)
    {
        if (
            !$voucher->is_active ||
            now()->lt($voucher->starts_at) ||
            now()->gt($voucher->expires_at) ||
            $voucher->used_quota >= $voucher->quota ||
            !$voucher->pharmacy ||
            $voucher->pharmacy->verification_status !== 'approved'
        ) {
            return back()->with(
                'error',
                'Voucher sudah tidak tersedia atau tidak dapat diklaim.'
            );
        }

        $claimedVouchers = session('claimed_vouchers', []);

        if (in_array($voucher->id, $claimedVouchers)) {
            return back()->with(
                'success',
                'Voucher ini sudah berhasil diklaim sebelumnya.'
            );
        }

        $claimedVouchers[] = $voucher->id;

        session()->put('claimed_vouchers', $claimedVouchers);

        return back()->with(
            'success',
            'Voucher berhasil diklaim. Kamu bisa memilihnya di keranjang.'
        );
    }
    /**
     * Menampilkan dashboard customer.
     */
    
    public function dashboard()
    {
        $data = $this->data();

        $medicines = collect($data['medicines'])->take(4);

        $transactions = Transaction::where('customer_id', auth()->id())
            ->with(['pharmacy', 'items'])
            ->latest()
            ->get();

        return view('customer.index', [
            'popular' => $medicines,
            'pharmacyCount' => count($data['pharmacies']),
            'medicineCount' => count($data['medicines']),
            'transactionCount' => $transactions->count(),
            'recentTransactions' => $transactions->take(3),
        ]);
    }


    /**
     * Menampilkan daftar obat.
     */
    public function medicines(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $medicines = collect($this->data()['medicines'])
            ->when($q !== '', fn ($collection) => $collection->filter(
                fn ($medicine) => stripos($medicine['name'], $q) !== false
            ))
            ->values();

        return view('customer.medicines.index', compact('medicines', 'q'));
    }

    /**
     * Menampilkan detail obat.
     */
    public function showMedicine($id)
    {
        $medicine = collect($this->data()['medicines'])
            ->firstWhere('id', (int) $id);

        abort_if(!$medicine, 404);

        $pharmacyIds = collect($medicine['offers'])
            ->pluck('pharmacy_id')
            ->unique()
            ->values();

        $vouchersByPharmacy = Voucher::whereIn('pharmacy_id', $pharmacyIds)
            ->where('is_active', true)
            ->where('starts_at', '<=', now())
            ->where('expires_at', '>=', now())
            ->whereColumn('used_quota', '<', 'quota')
            ->get()
            ->groupBy('pharmacy_id');

        foreach ($medicine['offers'] as &$offer) {
            $offer['vouchers'] = $vouchersByPharmacy->get(
                $offer['pharmacy_id'],
                collect()
            );
        }

        unset($offer);

        return view('customer.medicines.show', compact('medicine'));
    }

    /**
     * Menampilkan daftar apotek.
     */
    public function pharmacies()
    {
        $pharmacies = $this->data()['pharmacies'];

        return view('customer.pharmacies.index', compact('pharmacies'));
    }

    /**
     * Menampilkan riwayat permintaan konfirmasi lama.
     */
    /**
 * Menampilkan riwayat pembelian customer.
 */
    public function requests()
    {
        $transactions = Transaction::where('customer_id', auth()->id())
            ->with(['pharmacy', 'items'])
            ->latest()
            ->get();

        $requests = ConfirmationRequest::where('customer_id', auth()->id())
            ->with(['medicine', 'pharmacy'])
            ->latest()
            ->get();

        return view('customer.requests.index', compact('transactions', 'requests'));
    }

    /**
     * Menambahkan obat ke keranjang belanja.
     */
    public function addToCart(Request $request)
    {
        $validated = $request->validate(
            [
                'medicine_id' => 'required|integer|exists:medicines,id',
                'pharmacy_id' => 'required|integer|exists:pharmacies,id',
                'quantity' => 'required|integer|min:1',
            ],
            [
                'medicine_id.required' => 'Obat wajib dipilih.',
                'medicine_id.exists' => 'Obat tidak ditemukan.',
                'pharmacy_id.required' => 'Apotek wajib dipilih.',
                'pharmacy_id.exists' => 'Apotek tidak ditemukan.',
                'quantity.required' => 'Jumlah obat wajib diisi.',
                'quantity.integer' => 'Jumlah obat harus berupa angka.',
                'quantity.min' => 'Jumlah obat minimal 1.',
            ]
        );

        $medicine = Medicine::with('pharmacy')
            ->findOrFail($validated['medicine_id']);

        if (
            (int) $medicine->pharmacy_id !== (int) $validated['pharmacy_id'] ||
            !$medicine->is_available ||
            (int) $medicine->stock <= 0 ||
            !$medicine->pharmacy ||
            $medicine->pharmacy->verification_status !== 'approved'
        ) {
            return back()->with(
                'error',
                'Obat tidak tersedia untuk dipesan dari apotek tersebut.'
            );
        }

        $cart = session()->get('cart', []);

        if (empty($cart)) {
            session()->forget('checkout_voucher');
        }

        $key = (string) $medicine->id;

        $selectedVoucherId = session('checkout_voucher.voucher_id');
        if ($selectedVoucherId) {
            $voucher = Voucher::with('pharmacy')->find($selectedVoucherId);
            if ($voucher && (int) $voucher->pharmacy_id !== (int) $medicine->pharmacy_id) {
                return back()->with('error', "Voucher {$voucher->code} hanya berlaku untuk obat dari {$voucher->pharmacy->pharmacy_name}. Hapus obat dari apotek lain atau lepas voucher.");
            }
        }

        $currentQuantity = (int) ($cart[$key]['quantity'] ?? 0);
        $newQuantity = $currentQuantity + (int) $validated['quantity'];

        if ($newQuantity > (int) $medicine->stock) {
            return back()->with(
                'error',
                'Jumlah obat melebihi stok yang tersedia.'
            );
        }

        $cart[$key] = [
            'medicine_id' => $medicine->id,
            'pharmacy_id' => $medicine->pharmacy_id,
            'medicine_name' => $medicine->name,
            'pharmacy_name' => $medicine->pharmacy->pharmacy_name,
            'unit' => $medicine->unit,
            'unit_price' => (int) $medicine->price,
            'quantity' => $newQuantity,
            'stock' => (int) $medicine->stock,
        ];

        session()->put('cart', $cart);

        return back()->with(
            'success',
            'Obat berhasil ditambahkan ke keranjang.'
        );
    }

    /**
     * Menampilkan keranjang belanja.
     */
    public function cart()
    {
        $cart = session()->get('cart', []);

        foreach ($cart as $key => &$item) {
            $medicine = Medicine::with('pharmacy')->find($item['medicine_id'] ?? $key);
            if ($medicine) {
                $item['medicine_name'] = $medicine->name;
                $item['pharmacy_id'] = $medicine->pharmacy_id;
                $item['pharmacy_name'] = $medicine->pharmacy?->pharmacy_name ?? $item['pharmacy_name'];
                $item['unit'] = $medicine->unit;
                $item['unit_price'] = (int) $medicine->price;
                $item['stock'] = (int) $medicine->stock;
            }
        }
        unset($item);
        session()->put('cart', $cart);

        $subtotal = collect($cart)->sum(function ($item) {
            return (int) $item['unit_price'] * (int) $item['quantity'];
        });

        $claimedVoucherIds = array_map(
            'intval',
            session('claimed_vouchers', [])
        );

        $claimedVouchers = Voucher::with('pharmacy')
            ->whereIn('id', $claimedVoucherIds)
            ->where('is_active', true)
            ->where('starts_at', '<=', now())
            ->where('expires_at', '>=', now())
            ->whereColumn('used_quota', '<', 'quota')
            ->get();

        $selectedVoucher = $claimedVouchers->firstWhere('id', (int) session('checkout_voucher.voucher_id'));
        $savedVoucherDiscount = 0;
        if ($selectedVoucher) {
            $voucherSubtotal = collect($cart)->filter(fn ($item) => (int) $item['pharmacy_id'] === (int) $selectedVoucher->pharmacy_id)->sum(fn ($item) => $item['unit_price'] * $item['quantity']);
            $savedVoucherDiscount = $this->discounts->calculate($selectedVoucher, (int) $voucherSubtotal);
        }

        return view('customer.cart.index', [
            'cart' => $cart,
            'subtotal' => $subtotal,
            'claimedVouchers' => $claimedVouchers,
            'selectedVoucher' => $selectedVoucher,
            'savedVoucherDiscount' => $savedVoucherDiscount,
        ]);
    }

    public function cancelTransaction(Request $request, Transaction $transaction)
    {
        if ($transaction->customer_id !== auth()->id()) {
            abort(403);
        }

        $request->validate(['cancellation_reason' => ['required', 'string', 'max:1000']]);

        DB::transaction(function () use ($transaction, $request) {
            $locked = Transaction::with(['items', 'payment', 'checkout'])->lockForUpdate()->findOrFail($transaction->id);
            if ($locked->customer_id !== auth()->id() || $locked->order_status !== 'menunggu_konfirmasi' || $locked->stock_restored_at) {
                abort(422, 'Pesanan hanya dapat dibatalkan saat menunggu konfirmasi.');
            }

            $this->restoreCancelledTransaction($locked, 'customer', $request->cancellation_reason);
        });

        return back()->with('success', 'Pesanan berhasil dibatalkan.');
    }

    private function restoreCancelledTransaction(Transaction $transaction, string $cancelledBy, string $reason): void
    {
        foreach ($transaction->items as $item) {
            $medicine = $item->medicine()->lockForUpdate()->first();
            if ($medicine) {
                $medicine->increment('stock', $item->quantity);
                if ($medicine->stock > 0) {
                    $medicine->update(['is_available' => true]);
                }
            }
        }

        $transaction->update([
            'order_status' => 'dibatalkan',
            'payment_status' => 'dibatalkan',
            'cancelled_at' => now(),
            'cancelled_by' => $cancelledBy,
            'cancellation_reason' => $reason,
            'stock_restored_at' => now(),
        ]);

        $transaction->payment?->update([
            'status' => 'dibatalkan',
        ]);

        if ($transaction->checkout?->voucher_id) {
            Voucher::whereKey($transaction->checkout->voucher_id)
                ->where('used_quota', '>', 0)
                ->decrement('used_quota');
        }
    }

    /**
     * Mengubah jumlah obat di keranjang.
     */
    public function updateCart(Request $request, $id)
    {
        $validated = $request->validate(
            [
                'quantity' => 'required|integer|min:1',
            ],
            [
                'quantity.required' => 'Jumlah obat wajib diisi.',
                'quantity.integer' => 'Jumlah obat harus berupa angka.',
                'quantity.min' => 'Jumlah obat minimal 1.',
            ]
        );

        $cart = session()->get('cart', []);
        $key = (string) $id;

        if (!isset($cart[$key])) {
            return back()->with(
                'error',
                'Obat tidak ditemukan di keranjang.'
            );
        }

        $medicine = Medicine::with('pharmacy')->find($id);

        if (
            !$medicine ||
            !$medicine->is_available ||
            !$medicine->pharmacy ||
            $medicine->pharmacy->verification_status !== 'approved'
        ) {
            return back()->with(
                'error',
                'Obat sudah tidak tersedia.'
            );
        }

        if ((int) $validated['quantity'] > (int) $medicine->stock) {
            return back()->with(
                'error',
                'Jumlah obat melebihi stok yang tersedia.'
            );
        }

        $cart[$key]['quantity'] = (int) $validated['quantity'];
        $cart[$key]['stock'] = (int) $medicine->stock;
        $cart[$key]['unit_price'] = (int) $medicine->price;

        session()->put('cart', $cart);

        return back()->with(
            'success',
            'Jumlah obat berhasil diperbarui.'
        );
    }

    /**
     * Menghapus obat dari keranjang.
     */
    public function removeFromCart($id)
    {
        $cart = session()->get('cart', []);
        $key = (string) $id;

        if (!isset($cart[$key])) {
            return back()->with(
                'error',
                'Obat tidak ditemukan di keranjang.'
            );
        }

        unset($cart[$key]);

        if (empty($cart)) {
            session()->forget('checkout_voucher');
        }

        session()->put('cart', $cart);

        return back()->with(
            'success',
            'Obat berhasil dihapus dari keranjang.'
        );
    }

    /**
     * Fitur permintaan konfirmasi lama.
     * Dipertahankan sementara selama proses migrasi ke sistem pesanan.
     */
    public function storeRequest(Request $request, $id)
    {
        $validated = $request->validate(
            [
                'pharmacy_id' => 'required|integer|exists:pharmacies,id',
                'quantity' => 'nullable|integer|min:1',
                'note' => 'nullable|string|max:255',
            ],
            [
                'pharmacy_id.required' => 'Apotek wajib dipilih.',
                'pharmacy_id.integer' => 'ID apotek tidak valid.',
                'pharmacy_id.exists' => 'Apotek tidak ditemukan.',
                'quantity.integer' => 'Jumlah obat harus berupa angka.',
                'quantity.min' => 'Jumlah obat minimal 1.',
                'note.string' => 'Catatan harus berupa teks.',
                'note.max' => 'Catatan tidak boleh lebih dari 255 karakter.',
            ]
        );

        $pharmacyId = (int) $validated['pharmacy_id'];
        $pharmacy = Pharmacy::find($pharmacyId);
        $medicineGroup = Medicine::find($id);

        $medicine = $medicineGroup
            ? Medicine::where('name', $medicineGroup->name)
                ->where('pharmacy_id', $pharmacyId)
                ->first()
            : null;

        if (!$pharmacy || $pharmacy->verification_status !== 'approved') {
            return back()->withInput()->with(
                'error',
                'Apotek belum disetujui atau tidak ditemukan.'
            );
        }

        if (!$medicine) {
            return back()->withInput()->with(
                'error',
                'Obat tidak tersedia di apotek yang dipilih.'
            );
        }

        if ((int) $medicine->pharmacy_id !== $pharmacy->id) {
            return back()->withInput()->with(
                'error',
                'Obat tidak tersedia di apotek yang dipilih.'
            );
        }

        if (!$medicine->is_available) {
            return back()->withInput()->with(
                'error',
                'Obat sedang tidak tersedia.'
            );
        }

        ConfirmationRequest::create([
            'customer_id' => auth()->id(),
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'quantity' => $validated['quantity'] ?? 1,
            'note' => $validated['note'] ?? null,
            'status' => 'pending',
        ]);

        return redirect()->route('customer.requests')
            ->with(
                'success',
                'Permintaan konfirmasi berhasil dikirim ke apotek.'
            );
    }

    /**
     * Mengambil data obat dan apotek langsung dari database.
     */
    private function data(): array
    {
        $pharmacies = Pharmacy::where('verification_status', 'approved')
            ->withCount(['medicines' => function ($query) {
                $query->where('is_available', true);
            }])
            ->orderBy('pharmacy_name')
            ->get()
            ->map(function (Pharmacy $pharmacy) {
                return [
                    'id' => $pharmacy->id,
                    'name' => $pharmacy->pharmacy_name,
                    'address' => $pharmacy->address,
                    'phone' => $pharmacy->phone,
                    'medicine_count' => $pharmacy->medicines_count,
                ];
            })
            ->values()
            ->toArray();

        $dbMedicines = Medicine::with('pharmacy')
            ->where('is_available', true)
            ->whereHas('pharmacy', function ($query) {
                $query->where('verification_status', 'approved');
            })
            ->get();

        $medicinesGrouped = [];

        foreach ($dbMedicines as $medicine) {
            $pharmacy = $medicine->pharmacy;
            $key = strtolower(trim($medicine->name));

            if (!isset($medicinesGrouped[$key])) {
                $medicinesGrouped[$key] = [
                    'id' => $medicine->id,
                    'name' => $medicine->name,
                    'category' => $medicine->category ?? 'Umum',
                    'description' => $medicine->description ?? '',
                    'offers' => [],
                ];
            }

            if ($pharmacy) {
                $medicinesGrouped[$key]['offers'][] = [
                    'medicine_id' => $medicine->id,
                    'pharmacy_id' => $pharmacy->id,
                    'pharmacy' => $pharmacy->pharmacy_name,
                    'address' => $pharmacy->address,
                    'price' => $medicine->price,
                    'stock' => $medicine->stock,
                ];
            }
        }

        $medicines = array_values($medicinesGrouped);

        foreach ($medicines as &$medicine) {
            $medicine['min_price'] = count($medicine['offers']) > 0
                ? min(array_column($medicine['offers'], 'price'))
                : 0;

            $medicine['pharmacy_total'] = count($medicine['offers']);
        }

        unset($medicine);

        return compact('pharmacies', 'medicines');
    }

    /**
     * Mengambil riwayat permintaan konfirmasi lama.
     */
    private function requestsData(): array
    {
        if (auth()->check()) {
            $userRequests = ConfirmationRequest::where('customer_id', auth()->id())
                ->with(['medicine', 'pharmacy'])
                ->latest()
                ->get();

            return $userRequests->map(function ($request) {
                return [
                    'date' => $request->created_at->translatedFormat('d M Y H:i'),
                    'medicine' => $request->medicine->name ?? 'Obat',
                    'pharmacy' => $request->pharmacy->pharmacy_name ?? 'Apotek',
                    'quantity' => $request->quantity,
                    'note' => $request->note,
                    'status' => $request->status,
                    'response_note' => $request->response_note,
                    'responded_at' => $request->responded_at?->translatedFormat('d M Y H:i'),
                ];
            })->toArray();
        }

        return [];
    }
}
